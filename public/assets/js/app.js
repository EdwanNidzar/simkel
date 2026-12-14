document.addEventListener('DOMContentLoaded', function () {
    // Toggle sidebar pada layar kecil
    var toggleBtn = document.getElementById('sidebarToggleBtn');
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('show');
        }
        if (backdrop) {
            backdrop.classList.remove('show');
        }
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            if (backdrop) {
                backdrop.classList.toggle('show');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    // Toggle tampilkan/sembunyikan password di halaman login
    var togglePasswordButtons = document.querySelectorAll('.toggle-password');
    togglePasswordButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var targetId = button.getAttribute('data-target');
            var input = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }

            var isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            var icon = button.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });

    // Auto-dismiss flash alert selain error/warning setelah 6 detik
    var alerts = document.querySelectorAll('.alert-success, .alert-info');
    alerts.forEach(function (alertEl) {
        setTimeout(function () {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                var instance = bootstrap.Alert.getOrCreateInstance(alertEl);
                instance.close();
            }
        }, 6000);
    });

    // Inisialisasi DataTables Bootstrap 5
    if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.DataTable === 'function') {
        window.jQuery('.js-datatable').each(function () {
            var $table = window.jQuery(this);
            if (window.jQuery.fn.DataTable.isDataTable(this)) {
                return;
            }
            $table.DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                order: [],
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ s/d _END_ dari _TOTAL_ data',
                    infoEmpty: 'Menampilkan 0 data',
                    infoFiltered: '(disaring dari _MAX_ total data)',
                    zeroRecords: 'Tidak ada data yang cocok',
                    emptyTable: 'Belum ada data tersedia',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Berikutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });

        // Adjust kolom DataTable saat berpindah tab Bootstrap
        document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(function (tabBtn) {
            tabBtn.addEventListener('shown.bs.tab', function () {
                window.jQuery.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
            });
        });
    }
});
