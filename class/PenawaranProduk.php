<?php

require_once __DIR__ . "/Model.php";

class PenawaranProduk extends Model
{
    public function semua(): array
    {
        $sql = "SELECT pp.*, s.nama_supplier, p.nama_produk, p.merek, p.spesifikasi
                FROM PENAWARAN_PRODUK pp
                JOIN SUPPLIER s ON s.id_supplier = pp.id_supplier
                JOIN PRODUK p ON p.id_produk = pp.id_produk
                ORDER BY s.nama_supplier, p.nama_produk";

        return $this->run($sql)->fetchAll();
    }

    public function tambah(array $d): void
    {
        $sql = "INSERT INTO PENAWARAN_PRODUK (id_supplier, id_produk, harga)
                VALUES (?, ?, ?)";

        $this->run($sql, [
            $d["id_supplier"],
            $d["id_produk"],
            $d["harga"],
        ]);
    }

    public function ubah(int $s, string $p, int $harga): void
    {
        $this->run(
            "UPDATE PENAWARAN_PRODUK SET harga = ? WHERE id_supplier = ? AND id_produk = ?",
            [$harga, $s, $p]
        );
    }

    public function hapus(int $s, string $p): void
    {
        $this->run(
            "DELETE FROM PENAWARAN_PRODUK WHERE id_supplier = ? AND id_produk = ?",
            [$s, $p]
        );
    }

    public function opsiProdukSupplier(int $s): array
    {
        $sql = "SELECT p.id_produk, p.nama_produk, p.merek, p.spesifikasi, pp.harga
                FROM PENAWARAN_PRODUK pp
                JOIN PRODUK p ON p.id_produk = pp.id_produk
                WHERE pp.id_supplier = ?
                ORDER BY p.nama_produk";

        return $this->run($sql, [$s])->fetchAll();
    }

    public function cariKata(string $kata): array
    {
        $sql = "SELECT pp.*, s.nama_supplier, p.nama_produk, p.merek, p.spesifikasi
                FROM PENAWARAN_PRODUK pp
                JOIN SUPPLIER s ON s.id_supplier = pp.id_supplier
                JOIN PRODUK p ON p.id_produk = pp.id_produk
                WHERE s.nama_supplier LIKE ? OR p.id_produk LIKE ? OR p.nama_produk LIKE ? OR p.spesifikasi LIKE ?
                ORDER BY s.nama_supplier, p.nama_produk";

        return $this->run($sql, ["%$kata%", "%$kata%", "%$kata%", "%$kata%"])->fetchAll();
    }
}