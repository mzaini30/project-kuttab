<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Cetak semua rapot</title></head>
<body style="font-family:system-ui;max-width:520px;margin:40px auto">
<h2>Menyiapkan PDF rapot</h2>
<p>{{ $total }} santri, {{ $totalParts }} bagian.</p>
<p id="status">0 / {{ $totalParts }} bagian selesai</p>
<script>
const query = @json($query), token = @json($token), total = {{ $totalParts }};
async function run() {
  for (let part = 1; part <= total; part++) {
    const url = new URL(@json(route('raport.cetak-semua')), location.href);
    Object.entries(query).forEach(([k, v]) => url.searchParams.set(k, v));
    url.searchParams.set('token', token);
    url.searchParams.set('part', part);
    const response = await fetch(url);
    if (!response.ok) throw new Error('Gagal membuat bagian ' + part);
    document.getElementById('status').textContent = part + ' / ' + total + ' bagian selesai';
    if (part === total) {
      const blob = await response.blob();
      const link = document.createElement('a');
      link.href = URL.createObjectURL(blob);
      link.download = 'rapot-semua.pdf';
      link.click();
      URL.revokeObjectURL(link.href);
      document.getElementById('status').textContent += ' — PDF lengkap terunduh.';
    }
  }
}
run().catch(error => { document.getElementById('status').textContent = error.message; });
</script>
</body>
</html>
