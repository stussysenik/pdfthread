<?php page('Convert PDFs to clean data', '
<nav class="border-b border-slate-200 bg-white sticky top-0 z-10">
  <div class="max-w-5xl mx-auto px-6 h-14 flex items-center justify-between">
    <a href="/" class="font-semibold tracking-tight text-slate-900">PDFThread</a>
    <div class="text-sm text-slate-500 hidden sm:block">Bank · Invoice · Contract — one thread</div>
  </div>
</nav>

<main class="max-w-3xl mx-auto px-6 py-16" x-data="{ tab: \'bank\' }">
  <h1 class="text-4xl font-bold tracking-tight text-slate-900">Turn PDFs into clean data.</h1>
  <p class="mt-3 text-lg text-slate-600">Bank statements to CSV. Invoices to rows. Contracts from a template. No manual typing.</p>

  <div class="mt-10 flex gap-2 bg-slate-100 p-1 rounded-xl w-fit">
    <button @click="tab=\'bank\'"  :class="tab===\'bank\'  ? \'bg-white shadow text-slate-900\' : \'text-slate-500\'" class="px-4 py-2 rounded-lg text-sm font-medium transition">Bank → CSV</button>
    <button @click="tab=\'invoice\'" :class="tab===\'invoice\' ? \'bg-white shadow text-slate-900\' : \'text-slate-500\'" class="px-4 py-2 rounded-lg text-sm font-medium transition">Invoice → Row</button>
    <button @click="tab=\'contract\'" :class="tab===\'contract\' ? \'bg-white shadow text-slate-900\' : \'text-slate-500\'" class="px-4 py-2 rounded-lg text-sm font-medium transition">Contract → PDF</button>
  </div>

  <div x-show="tab===\'bank\'" x-cloak class="mt-8 bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
    <h2 class="text-xl font-semibold">Bank statement to CSV</h2>
    <p class="text-slate-500 mt-1 text-sm">Upload a PDF bank statement. Get a clean CSV with Date, Description, Amount, Balance.</p>
    <a href="/convert?type=bank" class="mt-6 inline-block bg-slate-900 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-800 transition">Start converting →</a>
  </div>

  <div x-show="tab===\'invoice\'" x-cloak class="mt-8 bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
    <h2 class="text-xl font-semibold">Invoice to spreadsheet row</h2>
    <p class="text-slate-500 mt-1 text-sm">Forward a PDF invoice. Extract total, tax, vendor, date — pushed to your sheet.</p>
    <a href="/convert?type=invoice" class="mt-6 inline-block bg-slate-900 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-800 transition">Start extracting →</a>
  </div>

  <div x-show="tab===\'contract\'" x-cloak class="mt-8 bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
    <h2 class="text-xl font-semibold">Contract & certificate generator</h2>
    <p class="text-slate-500 mt-1 text-sm">Fill a form. Get a branded, un-editable PDF. Per-document or templated in bulk.</p>
    <a href="/convert?type=contract" class="mt-6 inline-block bg-slate-900 text-white px-5 py-2.5 rounded-lg text-sm font-medium hover:bg-slate-800 transition">Start generating →</a>
  </div>

  <p class="mt-12 text-xs text-slate-400">Free thin loop · no account needed · files never stored</p>
</main>

<footer class="max-w-3xl mx-auto px-6 pb-10 text-xs text-slate-400">&copy; PDFThread</footer>
');
