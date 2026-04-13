<!DOCTYPE html>
<html>
<body>

<h2>Kirim Data</h2>

<input id="kode" placeholder="kode">
<input id="station" placeholder="station">
<button onclick="kirim()">Kirim</button>

<script>
function kirim(){
fetch('/api/tracking', {
method: 'POST',
headers: {
'Content-Type': 'application/json'
},
body: JSON.stringify({
kode: document.getElementById('kode').value,
station: document.getElementById('station').value
})
})
.then(res => res.json())
.then(data => alert("Berhasil"))
}
</script>

</body>
</html>