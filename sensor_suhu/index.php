<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Monitoring Suhu</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌡️ Sistem Monitoring Suhu Real-time</h1>
            <p>Data dari Sensor DHT11 + ESP32</p>
        </div>

        <div class="current-data" id="currentData">
            <!-- Data akan diisi oleh JavaScript -->
        </div>

        <!-- Chart Section -->
        <div class="chart-container">
            <div class="chart-card">
                <h2>📈 Grafik Suhu Real-time</h2>
                <div class="chart-wrapper">
                    <canvas id="suhuChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h2>💧 Grafik Kelembapan Real-time</h2>
                <div class="chart-wrapper">
                    <canvas id="kelembapanChart"></canvas>
                </div>
            </div>
        </div>

        <div class="table-container">
            <h2 style="margin-bottom: 15px; color: #333;">Riwayat Data Sensor</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Suhu (°C)</th>
                            <th>Kelembapan (%)</th>
                            <th>Status</th>
                            <th>Kipas</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody id="dataTable">
                        <!-- Data akan diisi oleh JavaScript -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let currentData = {
            suhu: 0,
            kelembapan: 0,
            status_suhu: 'normal'
        };

        // Variabel untuk menyimpan data sebelumnya
        let previousData = {
            suhu: null,
            kelembapan: null,
            waktu: null
        };

        // Variabel untuk chart
        let suhuChart, kelembapanChart;
        let timeLabels = [];
        let suhuData = [];
        let kelembapanData = [];
        const maxDataPoints = 20; // Jumlah maksimal data point di chart

        // Inisialisasi chart
        function initializeCharts() {
            const suhuCtx = document.getElementById('suhuChart').getContext('2d');
            const kelembapanCtx = document.getElementById('kelembapanChart').getContext('2d');

            suhuChart = new Chart(suhuCtx, {
                type: 'line',
                data: {
                    labels: timeLabels,
                    datasets: [{
                        label: 'Suhu (°C)',
                        data: suhuData,
                        borderColor: '#ff6384',
                        backgroundColor: 'rgba(255, 99, 132, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 0
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            min: 20,
                            max: 35,
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: '#666'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Waktu (HH:MM:SS)',
                                color: '#666',
                                font: {
                                    size: 12,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: '#666'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#666'
                            }
                        }
                    }
                }
            });

            kelembapanChart = new Chart(kelembapanCtx, {
                type: 'line',
                data: {
                    labels: timeLabels,
                    datasets: [{
                        label: 'Kelembapan (%)',
                        data: kelembapanData,
                        borderColor: '#36a2eb',
                        backgroundColor: 'rgba(54, 162, 235, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 0
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            min: 0,
                            max: 100,
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: '#666'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Waktu (HH:MM:SS)',
                                color: '#666',
                                font: {
                                    size: 12,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: '#666'
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                color: '#666'
                            }
                        }
                    }
                }
            });
        }

        // Fungsi untuk menentukan status kipas
        function getKipasStatus(statusSuhu) {
            return statusSuhu === 'panas' ? 'NYALA' : 'MATI';
        }

        // Fungsi untuk mendapatkan class badge kipas
        function getKipasBadgeClass(statusSuhu) {
            return statusSuhu === 'panas' ? 'badge-nyala' : 'badge-mati';
        }

        // Fungsi untuk memeriksa apakah ada data baru
        function hasNewData(latestData) {
            if (previousData.waktu === null) return true; // Data pertama kali
            
            const newTime = new Date(latestData.waktu).getTime();
            const previousTime = new Date(previousData.waktu).getTime();
            
            return newTime !== previousTime;
        }

        // Update chart dengan data baru HANYA jika ada data baru
        function updateCharts(suhu, kelembapan, waktu) {
            // Format waktu untuk label chart
            const date = new Date(waktu);
            const timeString = date.getHours().toString().padStart(2, '0') + ':' + 
                             date.getMinutes().toString().padStart(2, '0') + ':' + 
                             date.getSeconds().toString().padStart(2, '0');

            // Tambah data baru
            timeLabels.push(timeString);
            suhuData.push(suhu);
            kelembapanData.push(kelembapan);

            // Batasi jumlah data point
            if (timeLabels.length > maxDataPoints) {
                timeLabels.shift();
                suhuData.shift();
                kelembapanData.shift();
            }

            // Update chart
            suhuChart.update();
            kelembapanChart.update();

            // Simpan data saat ini sebagai data sebelumnya
            previousData = {
                suhu: suhu,
                kelembapan: kelembapan,
                waktu: waktu
            };
        }

        function updateCurrentData() {
            const currentDataDiv = document.getElementById('currentData');
            const statusClass = `status-${currentData.status_suhu}`;
            const badgeClass = `badge-${currentData.status_suhu}`;
            const kipasStatus = getKipasStatus(currentData.status_suhu);
            const kipasBadgeClass = getKipasBadgeClass(currentData.status_suhu);

            currentDataDiv.innerHTML = `
                <div class="data-card">
                    <h3>🌡️ Suhu Saat Ini</h3>
                    <div class="data-value ${statusClass}">${currentData.suhu.toFixed(1)} °C</div>
                </div>
                <div class="data-card">
                    <h3>💧 Kelembapan</h3>
                    <div class="data-value">${currentData.kelembapan.toFixed(1)} %</div>
                </div>
                <div class="data-card">
                    <h3>📊 Status</h3>
                    <div class="data-value">
                        <span class="status-badge ${badgeClass}">${currentData.status_suhu.toUpperCase()}</span>
                    </div>
                </div>
                <div class="data-card">
                    <h3>🌀 Kipas</h3>
                    <div class="data-value">
                        <span class="status-badge ${kipasBadgeClass}">${kipasStatus}</span>
                    </div>
                </div>
                <div class="data-card">
                    <h3>🕒 Update Terakhir</h3>
                    <div class="data-value" style="font-size: 1.2em;">${new Date().toLocaleTimeString('id-ID')}</div>
                </div>
            `;
        }

        function loadData() {
            fetch('api/get_data.php')
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('dataTable');
                    tableBody.innerHTML = '';

                    if (data.records && data.records.length > 0) {
                        // Update data terbaru
                        const latest = data.records[0];
                        
                        // Periksa apakah ada data baru
                        if (hasNewData(latest)) {
                            currentData = {
                                suhu: parseFloat(latest.suhu),
                                kelembapan: parseFloat(latest.kelembapan),
                                status_suhu: latest.status_suhu
                            };
                            
                            updateCurrentData();
                            updateCharts(currentData.suhu, currentData.kelembapan, latest.waktu);
                        } else {
                            // Hanya update waktu update terakhir jika tidak ada data baru
                            updateCurrentData();
                        }

                        // Isi tabel (selalu update tabel untuk konsistensi)
                        data.records.forEach((item, index) => {
                            const row = document.createElement('tr');
                            const statusClass = `badge-${item.status_suhu}`;
                            const kipasStatus = getKipasStatus(item.status_suhu);
                            const kipasBadgeClass = getKipasBadgeClass(item.status_suhu);
                            
                            row.innerHTML = `
                                <td>${index + 1}</td>
                                <td>${parseFloat(item.suhu).toFixed(1)}</td>
                                <td>${parseFloat(item.kelembapan).toFixed(1)}</td>
                                <td><span class="status-badge ${statusClass}">${item.status_suhu.toUpperCase()}</span></td>
                                <td><span class="status-badge ${kipasBadgeClass}">${kipasStatus}</span></td>
                                <td>${new Date(item.waktu).toLocaleString('id-ID')}</td>
                            `;
                            tableBody.appendChild(row);
                        });
                    } else {
                        tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Tidak ada data</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('dataTable').innerHTML = '<tr><td colspan="6" style="text-align: center;">Error loading data</td></tr>';
                });
        }

        // Inisialisasi saat halaman load
        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
            loadData(); // Load data pertama kali
        });

        // Refresh data setiap 3 detik
        setInterval(loadData, 3000);
    </script>

    <style>
        /* Tambahan style untuk badge kipas */
        .badge-nyala {
            background-color: #28a745;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }

        .badge-mati {
            background-color: #6c757d;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }
    </style>
</body>
</html>