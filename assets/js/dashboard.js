document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('classChart');
    if (!canvas || typeof Chart === 'undefined') return;
    const rows = window.mangoClassData || [];
    const labelsMap = {unripe:'Mentah', semi_ripe:'Setengah matang', ripe:'Matang', rotten:'Busuk'};
    const labels = ['unripe','semi_ripe','ripe','rotten'];
    const values = labels.map(label => {
        const found = rows.find(row => row.actual_label === label);
        return found ? Number(found.total) : 0;
    });
    new Chart(canvas, {
        type: 'bar',
        data: { labels: labels.map(x => labelsMap[x]), datasets: [{ label: 'Jumlah sampel', data: values, borderWidth: 1, borderRadius: 5 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
