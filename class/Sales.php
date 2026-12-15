<?php

require_once __DIR__ . "/Model.php";

class Sales extends Model
{
    public function semua(): array
    {
        $sql = "SELECT sa.*, s.nama_supplier
                FROM SALES sa
                JOIN SUPPLIER s ON s.id_supplier = sa.id_supplier
                ORDER BY sa.id_sales";

        return $this->run($sql)->fetchAll();
    }

    public function cari(int $id): ?array
    {
        $r = $this->run("SELECT * FROM SALES WHERE id_sales = ?", [$id])->fetch();

        return $r ?: null;
    }

    public function tambah(array $d): void
    {
        $sql = "INSERT INTO SALES (id_sales, nama_sales, no_hp, id_supplier)
                VALUES (?, ?, ?, ?)";

        $this->run($sql, [
            $d["id_sales"],
            $d["nama_sales"],
            $d["no_hp"],
            $d["id_supplier"],
        ]);
    }

    public function ubah(int $id, array $d): void
    {
        $sql = "UPDATE SALES
                SET nama_sales = ?, no_hp = ?, id_supplier = ?
                WHERE id_sales = ?";

        $this->run($sql, [
            $d["nama_sales"],
            $d["no_hp"],
            $d["id_supplier"],
            $id,
        ]);
    }

    public function hapus(int $id): void
    {
        $this->run("DELETE FROM SALES WHERE id_sales = ?", [$id]);
    }

    public function cariKata(string $kata): array
    {
        $sql = "SELECT sa.*, s.nama_supplier
                FROM SALES sa
                JOIN SUPPLIER s ON s.id_supplier = sa.id_supplier
                WHERE sa.nama_sales LIKE ? OR sa.no_hp LIKE ? OR s.nama_supplier LIKE ?
                ORDER BY sa.id_sales";

        return $this->run($sql, ["%$kata%", "%$kata%", "%$kata%"])->fetchAll();
    }
}