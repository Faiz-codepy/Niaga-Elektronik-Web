<?php

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8");
}

function rupiah($v): string
{
    return "Rp " . number_format((float) $v, 0, ",", ".");
}

function redirect(string $url): never
{
    header("Location: " . $url);
    exit;
}

function flash(string $pesan, string $jenis = "success"): void
{
    $_SESSION["flash"] = [
        "pesan" => $pesan,
        "jenis" => $jenis,
    ];
}