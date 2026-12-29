            <footer class="no-print py-8 text-center text-xs text-slate-400">Shopverse Admin <span class="mx-1">&middot;</span> Store management dashboard</footer>
        </main>
    </div>
</div>
<link rel="stylesheet" href="https://cdn.datatables.net/2.3.4/css/dataTables.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.3.4/js/dataTables.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tableOptions = {
            pageLength: 10,
            lengthMenu: [5, 10, 25, 50],
            layout: {
                topStart: 'pageLength',
                topEnd: 'search',
                bottomStart: 'info',
                bottomEnd: 'paging'
            }
        };
        document.querySelectorAll('.js-datatable').forEach((table) => {
            new DataTable(table, { ...tableOptions, order: [] });
        });
    });
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
