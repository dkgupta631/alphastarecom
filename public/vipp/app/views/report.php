<?php defined('VIPP') || exit; ?>
<section class="card">
  <div class="filters">
    <div class="chips" id="repChips">
      <?php foreach (['today' => 'Today', 'last7' => 'Last 7 days', 'this_week' => 'This week', 'this_month' => 'This month', 'last_month' => 'Last month', 'last90' => 'Last 90 days', 'this_year' => 'This year'] as $k => $v): ?>
        <button type="button" data-range="<?= $k ?>" class="chip<?= $k === 'this_month' ? ' on' : '' ?>"><?= e($v) ?></button>
      <?php endforeach; ?>
      <span class="custom-range on">
        <input type="date" id="repFrom" aria-label="From date"><span>→</span><input type="date" id="repTo" aria-label="To date">
        <button type="button" class="chip" id="repApply">Apply</button>
      </span>
      <a class="btn primary push" id="repExport" href="#"><?= icon('download', 17) ?> Export</a>
    </div>
  </div>
  <div class="stat-grid inner">
    <div class="stat flat"><div class="stat-ic blue"><?= icon('swap', 22) ?></div><div><small>Transactions</small><b data-t="count" data-fmt="int">–</b></div></div>
    <div class="stat flat"><div class="stat-ic green"><?= icon('wallet', 22) ?></div><div><small>Successful amount</small><b data-t="success_amount" data-fmt="money">–</b></div></div>
    <div class="stat flat"><div class="stat-ic indigo"><?= icon('check', 22) ?></div><div><small>Success / Pending / Failed</small><b><span data-t="success_count" data-fmt="int">–</span> / <span data-t="pending_count" data-fmt="int">–</span> / <span data-t="failed_count" data-fmt="int">–</span></b></div></div>
    <div class="stat flat"><div class="stat-ic amber"><?= icon('percent', 22) ?></div><div><small>Success rate</small><b data-t="success_rate" data-fmt="pct">–</b></div></div>
  </div>
  <div class="card-body"><div class="chart-box sm"><canvas id="repChart"></canvas></div></div>
  <div class="table-wrap">
    <table class="tx-table">
      <thead><tr><th>Date</th><th class="r">Transactions</th><th class="r">Success</th><th class="r">Pending</th><th class="r">Failed</th><th class="r">Successful amount</th><th class="r">Success rate</th></tr></thead>
      <tbody id="repBody"><tr><td colspan="7"><div class="loading">Loading report…</div></td></tr></tbody>
      <tfoot id="repFoot"></tfoot>
    </table>
  </div>
</section>