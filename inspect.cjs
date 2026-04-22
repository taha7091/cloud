const fs = require('fs');
const text = fs.readFileSync('app/Http/Controllers/Admin/SalesController.php', 'utf8');
const marker = "return view('admin.sales.create';
const idx = text.indexOf("return view('admin.sales.create'");
console.log('index', idx);
if (idx >= 0) {
    console.log(text.slice(idx - 200, idx + 200));
}
