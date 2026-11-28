BEGIN;

ALTER TABLE qiara.pesanan
    ADD COLUMN minimum_bulan_promo integer
        CHECK (minimum_bulan_promo IS NULL OR (
            sumber='Tamu' AND minimum_bulan_promo BETWEEN 1 AND durasi_bulan
            AND tarif_normal IS NOT NULL AND tarif_bulanan IS NOT NULL AND tarif_normal>tarif_bulanan
        ));

COMMIT;
