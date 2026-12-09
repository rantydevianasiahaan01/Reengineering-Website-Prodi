@php($pesan = isset($exception) && $exception->getMessage() !== '' ? $exception->getMessage() : 'Peran Anda tidak memiliki hak untuk membuka halaman ini.')
@include('errors.layout', ['code' => 403, 'title' => 'Akses Ditolak', 'message' => $pesan])
