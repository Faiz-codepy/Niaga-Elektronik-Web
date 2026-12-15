<?php

require_once __DIR__ . "/Model.php";

class Produk extends Model
{
    public function semua(): array
    {
        return $this->run("SELECT * FROM PRODUK ORDER BY id_produk")->fetchAll();
    }

    public function cari(string $id): ?array
    {
        $r = $this->run("SELECT * FROM PRODUK WHERE id_produk = ?", [$id])->fetch();

        return $r ?: null;
    }

    public function tambah(array $d): void
    {
        $sql = "INSERT INTO PRODUK (id_produk, nama_produk, merek, spesifikasi, stok)
                VALUES (?, ?, ?, ?, ?)";

        $this->run($sql, [
            $d["id_produk"],
            $d["nama_produk"],
            $d["merek"],
            $d["spesifikasi"],
            $d["stok"],
        ]);
    }

    public function ubah(string $id, array $d): void
    {
        $sql = "UPDATE PRODUK
                SET nama_produk = ?, merek = ?, spesifikasi = ?, stok = ?
                WHERE id_produk = ?";

        $this->run($sql, [
            $d["nama_produk"],
            $d["merek"],
            $d["spesifikasi"],
            $d["stok"],
            $id,
        ]);
    }

    public function hapus(string $id): void
    {
        $this->run("DELETE FROM PRODUK WHERE id_produk = ?", [$id]);
    }

    public function cariKata(string $kata): array
    {
        $sql = "SELECT * FROM PRODUK
                WHERE id_produk LIKE ? OR nama_produk LIKE ? OR merek LIKE ? OR spesifikasi LIKE ?
                ORDER BY nama_produk";

        return $this->run($sql, ["%$kata%", "%$kata%", "%$kata%", "%$kata%"])->fetchAll();
    }
}