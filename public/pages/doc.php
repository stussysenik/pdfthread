<?php page('Docs', '
<nav class="border-b border-slate-200 bg-white sticky top-0 z-10"><div class="max-w-5xl mx-auto px-6 h-14 flex items-center justify-between"><a href="/" class="font-semibold tracking-tight">PDFThread</a><a href="/" class="text-sm text-slate-500">← back</a></div></nav>
<main class="max-w-2xl mx-auto px-6 py-12 prose prose-slate">
<h1>How it works</h1>
<p>Three steps. No account.</p>
<ol><li><strong>Pick a product</strong> — bank, invoice, or contract.</li><li><strong>Upload a PDF</strong> — drag, drop, or click. Under 10mb.</li><li><strong>Get your data</strong> — preview the rows, download the CSV.</li></ol>
<h2>API</h2>
<p>The extraction bridge is a JSON endpoint: <code>POST /api/extract</code> with <code>file</code> (PDF) and <code>type</code> (bank|invoice|contract). Returns rows + meta. Download via <code>/api/download?job=&lt;id&gt;&amp;type=&lt;t&gt;&amp;fmt=csv</code>.</p>
<h2>Privacy</h2>
<p>Files are processed in memory and deleted immediately. Nothing is stored. Nothing is logged.</p>
</main>');
