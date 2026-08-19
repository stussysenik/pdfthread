<?php
$type = preg_replace('/[^a-z]/', '', $_GET['type'] ?? 'bank');
$labels = [
    'bank'    => ['title' => 'Bank statement to CSV', 'hint' => 'Upload your PDF bank statement', 'cta' => 'Extract CSV'],
    'invoice' => ['title' => 'Invoice extractor', 'hint' => 'Upload a PDF invoice or receipt', 'cta' => 'Extract fields'],
    'contract'=> ['title' => 'Contract generator', 'hint' => 'Upload a PDF template (or use ours)', 'cta' => 'Generate PDF'],
];
$l = $labels[$type] ?? $labels['bank'];
page($l['title'], '
<nav class="border-b border-slate-200 bg-white sticky top-0 z-10">
  <div class="max-w-5xl mx-auto px-6 h-14 flex items-center justify-between">
    <a href="/" class="font-semibold tracking-tight text-slate-900">PDFThread</a>
    <a href="/" class="text-sm text-slate-500 hover:text-slate-900">← All products</a>
  </div>
</nav>

<main class="max-w-2xl mx-auto px-6 py-12"
  x-data="converter()" x-init="init(\'' . $type . '\')">
  <h1 class="text-3xl font-bold tracking-tight text-slate-900">' . $l['title'] . '</h1>

  <!-- drop zone -->
  <div @dragover.prevent="drag=true" @dragleave.prevent="drag=false"
       @drop.prevent="drag=false; handle($event.dataTransfer.files[0])"
       :class="drag ? \'border-slate-900 bg-slate-100\' : \'border-slate-300\'"
       class="mt-8 border-2 border-dashed rounded-2xl p-12 text-center transition cursor-pointer"
       onClick="$(\'#file\').click()">
    <input type="file" id="file" class="hidden" accept="application/pdf" onChange="handle(this.files[0])">
    <template x-if="!file">
      <div>
        <div class="text-4xl">📄</div>
        <p class="mt-3 font-medium text-slate-700">' . $l['hint'] . '</p>
        <p class="text-xs text-slate-400 mt-1">click or drop · PDF only · 10mb max</p>
      </div>
    </template>
    <template x-if="file">
      <div class="text-left flex items-center justify-between">
        <div>
          <p class="font-medium text-slate-800" x-text="file.name"></p>
          <p class="text-xs text-slate-400" x-text="(file.size/1024).toFixed(0) + \' kb\'"></p>
        </div>
        <button @click.stop="submit()" :disabled="busy"
          class="bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-slate-800 disabled:opacity-50">
          <span x-show="!busy">' . $l['cta'] . '</span>
          <span x-show="busy" x-text="status"></span>
        </button>
      </div>
    </template>
  </div>

  <!-- progress -->
  <div x-show="busy" x-cloak class="mt-6">
    <div class="h-1.5 bg-slate-200 rounded-full overflow-hidden">
      <div class="h-full bg-slate-900 transition-all duration-300" :style="\'width:\'+progress+\'%\'"></div>
    </div>
    <p class="text-xs text-slate-500 mt-2" x-text="status"></p>
  </div>

  <!-- error -->
  <div x-show="error" x-cloak class="mt-6 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 text-sm" x-text="error"></div>

  <!-- result -->
  <div x-show="result" x-cloak class="mt-8 bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
      <div>
        <p class="font-semibold text-slate-900">Extracted <span x-text="result?.rows?.length || 0"></span> rows</p>
        <p class="text-xs text-slate-400" x-text="result?.meta?.pages + \' page(s) · \' + result?.meta?.engine"></p>
      </div>
      <div class="flex gap-2">
        <a :href="\'/api/download?job=\'+job+\'&type='.$type.'&fmt=csv\'"
           class="text-sm bg-slate-900 text-white px-4 py-2 rounded-lg hover:bg-slate-800">Download CSV</a>
      </div>
    </div>
    <div class="max-h-80 overflow-auto">
      <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase sticky top-0">
          <tr><th class="text-left px-4 py-2">Date</th><th class="text-left px-4 py-2">Description</th><th class="text-right px-4 py-2">Amount</th><th class="text-right px-4 py-2">Balance</th></tr>
        </thead>
        <tbody>
          <template x-for="r in (result?.rows || []).slice(0,50)" :key="r.date+r.desc">
            <tr class="border-t border-slate-100 hover:bg-slate-50">
              <td class="px-4 py-2 text-slate-600" x-text="r.date"></td>
              <td class="px-4 py-2 text-slate-800" x-text="r.desc"></td>
              <td class="px-4 py-2 text-right tabular-nums" :class="(r.amount||0)<0 ? \'text-red-600\' : \'text-emerald-600\'" x-text="fmt(r.amount)"></td>
              <td class="px-4 py-2 text-right tabular-nums text-slate-500" x-text="fmt(r.balance)"></td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </div>
</main>

<script>
function converter() {
  return {
    type: "bank", file: null, drag: false, busy: false, progress: 0,
    status: "", error: "", result: null, job: "",
    init(t){ this.type = t; },
    handle(f) {
      if (!f) return;
      if (f.type !== "application/pdf") { this.error = "PDF files only."; return; }
      if (f.size > 10*1024*1024) { this.error = "Under 10mb please."; return; }
      this.file = f; this.error = ""; this.result = null;
    },
    fmt(n) {
      n = Number(n)||0; return (n<0?"-$":"$")+Math.abs(n).toFixed(2);
    },
    submit() {
      if (!this.file || this.busy) return;
      this.busy = true; this.progress = 5; this.error = "";
      this.status = "Uploading…";
      const fd = new FormData();
      fd.append("file", this.file);
      fd.append("type", this.type);
      const tick = setInterval(() => { if (this.progress < 85) this.progress += Math.random()*8; }, 400);
      $.ajax({
        url: "/api/extract", type: "POST", data: fd,
        processData: false, contentType: false,
        success: (d) => {
          clearInterval(tick); this.progress = 100;
          if (d.error) { this.error = d.error; this.busy = false; return; }
          this.result = d; this.job = d.job;
          this.status = "Done"; setTimeout(() => this.busy = false, 300);
        },
        error: (x) => { clearInterval(tick);
          this.error = (x.responseJSON?.error) || "Something went wrong.";
          this.busy = false;
        }
      });
    }
  }
}
</script>
');
