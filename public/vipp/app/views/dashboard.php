<?php defined('VIPP') || exit;
$cards = [
    ['count',          'Total Transaction Count',  'cash',     'navy',  'int'],
    ['today_amount',   "Today's Transaction Amount", 'dollar', 'light', 'money'],
    ['success_count',  'Successful Transactions',  'check',    'gray',  'int'],
    ['month_amount',   'Monthly Transaction Amount', 'calendar', 'red', 'money'],
    ['success_amount', 'Total Successful Amount',  'dollar',   'navy',  'money'],
    ['pending_amount', 'Pending Amount',           'clock',    'light', 'money'],
    ['failed_count',   'Failed Transactions',      'x',        'gray',  'int'],
    ['success_rate',   'Success Rate',             'percent',  'red',   'pct'],
];
?>
<section class="kpi-grid">
  <?php foreach ($cards as [$k, $label, $ic, $tone, $fmt]): ?>
  <div class="kpi <?= $tone ?>">
    <div class="kpi-ic"><?= icon($ic, 24) ?></div>
    <div class="kpi-body">
      <div class="kpi-val" data-k="<?= $k ?>" data-fmt="<?= $fmt ?>"><span class="sk"></span></div>
      <div class="kpi-label"><?= e($label) ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<section class="grid-2">
  <div class="card">
    <div class="card-head">
      <h2>Transaction Overview</h2>
      <div class="seg" id="chartRange">
        <button data-days="7" class="on">Last 7 days</button>
        <button data-days="30">Last 30 days</button>
        <button data-days="90">Last 90 days</button>
        <button data-days="365">Last 365 days</button>
      </div>
    </div>
    <div class="card-body">
      <div class="chart-title" id="chartTitle">Successful amount – Last 7 days</div>
      <div class="chart-box"><canvas id="mainChart"></canvas></div>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Status Breakdown</h2><span class="muted sm">All time</span></div>
    <div class="card-body">
      <div class="donut-box"><canvas id="statusChart"></canvas><div class="donut-center"><b data-k="success_rate" data-fmt="pct">–</b><small>success</small></div></div>
      <ul class="legend" id="statusLegend">
        <li><i class="d success"></i>Success<b data-k="success_count" data-fmt="int">–</b></li>
        <li><i class="d pending"></i>Pending<b data-k="pending_count" data-fmt="int">–</b></li>
        <li><i class="d failed"></i>Failed<b data-k="failed_count" data-fmt="int">–</b></li>
      </ul>
    </div>
  </div>
</section>

<section class="card">
  <div class="card-head">
    <h2>Latest Transactions <span class="live-tag"><span class="live-dot"></span>Live</span></h2>
    <a class="btn ghost sm" href="<?= e(base_url('/dashboard/transactions')) ?>">View all <?= icon('chev', 14) ?></a>
  </div>
  <div class="table-wrap">
    <table class="tx-table tx-cards">
      <thead><tr><th>Transaction / Reference</th><th>Customer name</th><th class="r">Amount</th><th>Channel</th><th>Status</th><th>Created time</th><th class="c">Action</th></tr></thead>
      <tbody id="latestBody"><tr><td colspan="7"><div class="loading">Loading transactions…</div></td></tr></tbody>
    </table>
  </div>
</section>