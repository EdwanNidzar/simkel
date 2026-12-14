<?php

use App\Config\App;

?>
    </div>

    <footer class="bg-white border-top py-3 px-4 mt-auto">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
            <div>
                <strong><?= App::e(App::APP_NAME) ?></strong> &mdash; <?= App::e(App::APP_FULL_NAME) ?>
            </div>
            <div>
                <?= App::e(App::APP_REGION) ?> &bull; Perwali No. 85 Tahun 2025
            </div>
        </div>
    </footer>
</main>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="<?= App::e(App::asset('js/app.js')) ?>"></script>
</body>
</html>
