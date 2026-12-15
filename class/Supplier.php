<?php

require_once __DIR__ . "/Model.php";

class Supplier extends Model
{
    public function semua(): array
    {
        $sql = "SELECT s.*,
                       (SELECT COUNT(*)
                        FROM PENAWARAN_PRODUK pp
                        WHERE pp.id_supplier = s.id_supplier) AS jumlah_produk
                FROM SUPPLIER s
                ORDER BY s.id_supplier";

        return $this->run($sql)->fetchAll();
    }

    public function cari(int $id): ?array
    {
        $r = $this->run("SELECT * FROM SUPPLIER WHERE id_supplier = ?", [$id])->fetch();

        return $r ?: null;
    }

    public function tambah(array $d): void
    {
        $sql = "INSERT INTO SUPPLIER (id_supplier, nama_supplier)
                VALUES (?, ?)";

        $this->run($sql, [
            $d["id_supplier"],
            $d["nama_supplier"],
        ]);
    }

    public function ubah(int $id, array $d): void
    {
        $sql = "UPDATE SUPPLIER
                SET nama_supplier = ?
                WHERE id_supplier = ?";

        $this->run($sql, [
            $d["nama_supplier"],
            $id,
        ]);
    }

    public function hapus(int $id): void
    {
        $this->run("DELETE FROM SUPPLIER WHERE id_supplier = ?", [$id]);
    }

    public function cariKata(string $kata): array
    {
        $sql = "SELECT s.*,
                       (SELECT COUNT(*)
                        FROM PENAWARAN_PRODUK pp
                        WHERE pp.id_supplier = s.id_supplier) AS jumlah_produk
                FROM SUPPLIER s
                WHERE s.nama_supplier LIKE ? OR CAST(s.id_supplier AS CHAR) LIKE ?
                ORDER BY s.id_supplier";

        return $this->run($sql, ["%$kata%", "%$kata%"])->fetchAll();
    }
}