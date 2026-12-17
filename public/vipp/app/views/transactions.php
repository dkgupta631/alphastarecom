<?php defined('VIPP') || exit; ?>
<section class="stat-grid">
  <div class="stat"><div class="stat-ic blue"><?= icon('cash', 22) ?></div><div><small>Total amount</small><b data-s="total_amount" data-fmt="money"><span class="sk"></span></b></div></div>
  <div class="stat"><div class="stat-ic green"><?= icon('wallet', 22) ?></div><div><small>Successful amount</small><b data-s="success_amount" data-fmt="money"><span class="sk"></span></b></div></div>
  <div class="stat"><div class="stat-ic amber"><?= icon('clock', 22) ?></div><div><small>Pending amount</small><b data-s="pending_amount" data-fmt="money"><span class="sk"></span></b></div></div>
  <div class="stat"><div class="stat-ic indigo"><?= icon('swap', 22) ?></div><div><small>Transactions</small><b data-s="count" data-fmt="int"><span class="sk"></span></b><em class="ok"><span class="dot"></span><span data-s="success_rate" data-fmt="pct">0%</span> success</em></div></div>
</section>

<section class="card">
  <form class="filters" id="txFilters" autocomplete="off" onsubmit="return false">
    <div class="filter-row">
      <label class="search"><?= icon('search', 18) ?><input type="search" name="q" placeholder="Search reference, order, customer or amount…" value="<?= e($f['q']) ?>"></label>
      <select name="status" class="select">
        <option value="">All Status</option>
        <?php foreach (['success' => 'Success', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $k => $v): ?>
          <option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
      <a class="btn primary" id="exportBtn" href="#"><?= icon('download', 17) ?> Export</a>
    </div>
    <div class="chips" id="rangeChips">
      <?php foreach (date_presets() as $k => $v): ?>
        <button type="button" data-range="<?= $k ?>" class="chip<?= $f['preset'] === $k ? ' on' : '' ?>"><?= e($v) ?></button>
      <?php endforeach; ?>
      <span class="custom-range<?= $f['preset'] === 'custom' ? ' on' : '' ?>">
        <input type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>" aria-label="From date">
        <span>→</span>
        <input type="date" name="to" value="<?= e($_GET['to'] ?? '') ?>" aria-label="To date">
        <button type="button" class="chip" id="applyCustom">Apply</button>
      </span>
    </div>
    <input type="hidden" name="range" value="<?= e($f['preset']) ?>">
  </form>

  <div class="range-line"><span id="rangeLabel"><?= e($f['label']) ?></span><span class="muted" id="resultCount"></span><span class="live-tag"><span class="live-dot"></span>Auto-refresh</span></div>

  <div class="table-wrap">
    <table class="tx-table tx-cards">
      <thead><tr><th class="c">#</th><th>Transaction ID</th><th>Customer name</th><th class="r">Amount</th><th>Channel</th><th>Status</th><th>Created time</th><th class="c">Action</th></tr></thead>
      <tbody id="txBody"><tr><td colspan="8"><div class="loading">Loading transactions…</div></td></tr></tbody>
    </table>
  </div>
  <div class="pager">
    <div class="per">Rows
      <select id="perPage" class="select sm"><option>10</option><option selected>25</option><option>50</option><option>100</option></select>
    </div>
    <div class="pages" id="pages"></div>
  </div>
</section>