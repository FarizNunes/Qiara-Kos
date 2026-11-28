<?php
$table=$_GET['tabel']??'kamar';
demand(resourceAllowed($table,$u),'Tabel ini hanya dapat dikelola oleh peran yang sesuai.');
$columns=RESOURCES[$table];$key=$columns[0];
$archive = $table === 'penghuni' && ($_GET['arsip'] ?? '') === '1';
$archiveQuery = $archive ? '&amp;arsip=1' : '';
$list = $table === 'penghuni'
    ? rows("SELECT p.* FROM penghuni p WHERE (
        EXISTS (SELECT FROM kontrak_sewa k WHERE k.id_penghuni=p.id_penghuni AND k.status_kontrak='Selesai')
        AND NOT EXISTS (SELECT FROM kontrak_sewa k WHERE k.id_penghuni=p.id_penghuni AND k.status_kontrak='Aktif')
      ) = ?::boolean ORDER BY p.id_penghuni", [$archive ? 'true' : 'false'])
    : rows("SELECT * FROM $table ORDER BY $key");
$edit=null;foreach($list as $r)if(trim($r[$key])===($_GET['edit']??''))$edit=$r;
$dependencies = $edit && $table === 'penghuni' ? tenantDeleteDependencies(trim($edit[$key])) : [];
function labelCol(string $s):string{return ucfirst(str_replace('_',' ',$s));}
$choices=['status_kamar'=>['Available','Occupied','Maintenance'],'kondisi_barang'=>['Baik','Rusak'],'jenis_kelamin'=>['L','P']];
$refs=['id_kamar'=>['kamar','id_kamar','nomor_kamar'],'id_cabang'=>['cabang','id_cabang','nama_cabang'],'id_staf'=>['staf','id_staf','nama_lengkap'],'id_atasan'=>['staf','id_staf','nama_lengkap']];
?><h1>Data master</h1><nav class="chips"><?php foreach(RESOURCES as $t=>$cols)if(resourceAllowed($t,$u)):?><a class="btn light <?=$t===$table?'chosen':''?>" href="?page=master&amp;tabel=<?=$t?>"><?=h(labelCol($t))?></a><?php endif?></nav>
<?php if ($table === 'penghuni'): ?>
    <nav class="chips" aria-label="Status penghuni">
        <a class="btn light <?=$archive ? '' : 'chosen'?>" href="?page=master&amp;tabel=penghuni">Daftar penghuni</a>
        <a class="btn light <?=$archive ? 'chosen' : ''?>" href="?page=master&amp;tabel=penghuni&amp;arsip=1">Arsip penghuni</a>
    </nav>
<?php endif; ?>
<div class="split"><article class="panel"><h2><?=$archive ? 'Arsip penghuni' : h(labelCol($table))?></h2>
<?php if (!$list && $archive): ?><p>Belum ada penghuni di arsip.</p><?php endif; ?>
<label>Cari data<input data-search="records" placeholder="Kode atau nama"></label><div class="scroll"><table id="records"><tr><?php foreach(array_slice($columns,0,3) as $c)echo '<th>'.h(labelCol($c)).'</th>';?><th></th></tr><?php foreach($list as $r):?><tr data-record="<?=h(trim($r[$key]).' '.$r[$columns[1]])?>"><?php foreach(array_slice($columns,0,3) as $c):?><td><?=h($c==='nik'?substr($r[$c],0,4).' •••• •••• '.substr($r[$c],-4):$r[$c])?></td><?php endforeach?><td><a href="?page=master&amp;tabel=<?=$table?><?=$archiveQuery?>&amp;edit=<?=urlencode(trim($r[$key]))?>">Ubah</a></td></tr><?php endforeach?></table></div></article>
<article class="panel"><h2><?=$edit?'Ubah':'Tambah'?> <?=h(str_replace('_',' ',$table))?></h2><form method="post"><?=form('record')?><input type="hidden" name="mode" value="<?=$edit?'ubah':'baru'?>"><input type="hidden" name="tabel" value="<?=$table?>"><input type="hidden" name="key" value="<?=h($edit[$key]??'')?>"><input type="hidden" name="version" value="<?=hash('sha256',json_encode($edit))?>">
<?php foreach($columns as $c):$v=trim((string)($edit[$c]??($c==='tarif_bulanan'?'1500000':'')));$opt=in_array($c,['id_atasan','nomor_rekening'])||($edit && $c==='nik');?><label><?=h(labelCol($c))?><?php if($edit && $c===$key):?><input value="<?=h($v)?>" disabled>
<?php elseif(isset($choices[$c])):?><select name="<?=$c?>"><?php foreach($choices[$c] as $o)echo '<option '.($v===$o?'selected':'').'>'.h($o).'</option>';?></select>
<?php elseif(isset($refs[$c]) && ($c!==$key || in_array($table,['staf_administrasi','staf_pemeliharaan']))):[$t,$k,$l]=$refs[$c];?><select name="<?=$c?>" <?=$opt?'':'required'?>><?php if($opt)echo '<option value="">Tanpa atasan</option>';optionList(rows("SELECT $k,$l FROM $t ORDER BY $k"),$k,$l,$v);?></select>
<?php else:$num=in_array($c,['tarif_bulanan','lantai','tunjangan_jabatan']);?><input name="<?=$c?>" type="<?=str_starts_with($c,'tanggal_')?'date':($num?'number':'text')?>" <?=$num?'min="0" step="any"':''?> <?=$c==='nik'?'pattern="[0-9]{16}" maxlength="16"':''?> <?=$c===$key?'maxlength="7"':''?> value="<?=h($c==='nik'?'':$v)?>" <?=$opt?'':'required'?> <?=($edit && $c==='nik')?'placeholder="Kosongkan untuk mempertahankan NIK"':''?>><?php endif?></label><?php endforeach?><button>Simpan</button></form>
<?php if ($edit): ?>
    <?php if ($dependencies): ?>
        <section class="line" aria-label="Relasi data penghuni">
            <strong>Penghuni ini masih terhubung ke data berikut</strong>
            <ul>
                <?php foreach ($dependencies as $dependency): ?>
                    <li>
                        <?php if ($dependency['kode'] !== null): ?>
                            <a href="?page=kontrak&amp;id=<?=rawurlencode($dependency['kode'])?>">Kontrak <?=h($dependency['kode'])?></a>
                            · <?=h($dependency['status'])?>
                        <?php else: ?>
                            <?=h($dependency['jenis'])?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p>Penghapusan dikunci untuk menjaga riwayat penghuni.</p>
        </section>
    <?php else: ?>
        <form method="post" data-confirm="Hapus data yang dipilih?">
            <?=form('record')?>
            <input type="hidden" name="mode" value="hapus">
            <input type="hidden" name="key" value="<?=h($edit[$key])?>">
            <input type="hidden" name="version" value="<?=hash('sha256',json_encode($edit))?>">
            <input type="hidden" name="tabel" value="<?=$table?>">
            <button class="light">Hapus data</button>
        </form>
    <?php endif; ?>
    <a href="?page=master&amp;tabel=<?=$table?>">Tambah data baru</a>
<?php endif; ?>
</article></div>
