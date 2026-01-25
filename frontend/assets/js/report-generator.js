/**
 * PlantPulse Report Generator
 * Generates professional HTML reports that open in new tabs
 */

class ReportGenerator {
    constructor() {
        this.projectTitle = 'PlantPulse';
    }

    /**
     * Format current date and time
     */
    getFormattedDate() {
        const now = new Date();
        const date = now.toLocaleDateString('en-GB', { 
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        }).replace(/\//g, '/');
        return date;
    }

    getFormattedTime() {
        const now = new Date();
        return now.toLocaleTimeString('en-GB', { 
            hour: '2-digit', 
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        });
    }

    /**
     * Generate report HTML template
     */
    generateReportHTML(reportTitle, columns, data, totalEntries) {
        const date = this.getFormattedDate();
        const time = this.getFormattedTime();
        
        return `
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>${reportTitle} - ${this.projectTitle}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
            padding-top: 80px; /* Space for fixed buttons */
        }

        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: relative;
            z-index: 1;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #2d5016;
        }

        .report-title {
            text-align: center;
            flex: 1;
        }

        .report-title h1 {
            font-size: 32px;
            color: #2d5016;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .report-title h2 {
            font-size: 20px;
            color: #666;
            font-weight: 400;
        }

        .report-datetime {
            text-align: right;
            color: #666;
            font-size: 14px;
            min-width: 150px;
        }

        .report-datetime div {
            margin-bottom: 3px;
        }

        .report-datetime strong {
            color: #333;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 14px;
        }

        .report-table thead {
            background: #2d5016;
            color: white;
        }

        .report-table th {
            padding: 12px 10px;
            text-align: left;
            font-weight: 600;
            border: 1px solid #1a3009;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }

        .report-table td {
            padding: 10px;
            border: 1px solid #ddd;
            color: #333;
        }

        .report-table tbody tr:nth-child(even) {
            background: #f9f9f9;
        }

        .report-table tbody tr:hover {
            background: #f0f7f0;
        }

        .report-footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
            color: #666;
            font-size: 14px;
            text-align: center;
        }

        .entry-count {
            margin: 20px 0;
            color: #666;
            font-size: 14px;
            font-style: italic;
        }

        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #2d5016;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .print-button:hover {
            background: #1a3009;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.3);
        }

        .action-buttons {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 1000;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .action-buttons button {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }

        .btn-print {
            background: #2d5016;
            color: white;
        }

        .btn-print:hover {
            background: #1a3009;
            transform: translateY(-2px);
        }

        .btn-pdf {
            background: #d32f2f;
            color: white;
        }

        .btn-pdf:hover {
            background: #b71c1c;
            transform: translateY(-2px);
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .report-container {
                box-shadow: none;
                padding: 20px;
            }

            .action-buttons {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 120px; /* More space on mobile */
            }

            .report-container {
                padding: 20px;
            }

            .report-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .report-datetime {
                text-align: center;
                margin-top: 15px;
            }

            .report-table {
                font-size: 12px;
                overflow-x: auto;
                display: block;
            }

            .report-table th,
            .report-table td {
                padding: 8px 5px;
                white-space: nowrap;
            }

            .action-buttons {
                position: fixed;
                top: 10px;
                left: 50%;
                transform: translateX(-50%);
                right: auto;
                flex-direction: row;
                width: auto;
            }

            .action-buttons button {
                padding: 10px 16px;
                font-size: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="action-buttons">
        <button class="btn-print" onclick="window.print()">🖨️ Print</button>
        <button class="btn-pdf" onclick="downloadPDF()">📄 Download PDF</button>
    </div>

    <div class="report-container">
        <div class="report-header">
            <div style="width: 150px;"></div>
            <div class="report-title">
                <h1>${this.projectTitle}</h1>
                <h2>${reportTitle}</h2>
            </div>
            <div class="report-datetime">
                <div><strong>Date:</strong> ${date}</div>
                <div><strong>Time:</strong> ${time}</div>
            </div>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    ${columns.map(col => `<th>${col}</th>`).join('')}
                </tr>
            </thead>
            <tbody>
                ${data.map(row => `
                    <tr>
                        ${row.map(cell => `<td>${cell}</td>`).join('')}
                    </tr>
                `).join('')}
            </tbody>
        </table>

        <div class="entry-count">
            Showing ${data.length} of ${totalEntries} entries
        </div>

        <div class="report-footer">
            <p>Generated by ${this.projectTitle} Admin Panel</p>
            <p>© ${new Date().getFullYear()} ${this.projectTitle}. All rights reserved.</p>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <script>
        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('l', 'mm', 'a4');
            
            // Add header
            const pageWidth = doc.internal.pageSize.getWidth();
            doc.setFontSize(18);
            doc.setFont('helvetica', 'bold');
            doc.text('${this.projectTitle}', pageWidth / 2, 15, { align: 'center' });
            
            doc.setFontSize(14);
            doc.setFont('helvetica', 'normal');
            doc.text('${reportTitle}', pageWidth / 2, 23, { align: 'center' });
            
            doc.setFontSize(10);
            doc.text('Date: ${date}', pageWidth - 15, 15, { align: 'right' });
            doc.text('Time: ${time}', pageWidth - 15, 20, { align: 'right' });
            
            // Add table
            const tableData = ${JSON.stringify(data)};
            const columns = ${JSON.stringify(columns)};
            
            doc.autoTable({
                head: [columns],
                body: tableData,
                startY: 30,
                theme: 'grid',
                styles: {
                    fontSize: 9,
                    cellPadding: 3
                },
                headStyles: {
                    fillColor: [45, 80, 22],
                    textColor: [255, 255, 255],
                    fontStyle: 'bold'
                },
                alternateRowStyles: {
                    fillColor: [249, 249, 249]
                }
            });
            
            // Add footer
            const pageCount = doc.internal.getNumberOfPages();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                doc.setFontSize(9);
                doc.text(
                    'Page ' + i + ' of ' + pageCount,
                    pageWidth / 2,
                    doc.internal.pageSize.getHeight() - 10,
                    { align: 'center' }
                );
            }
            
            doc.save('${reportTitle.replace(/\s+/g, '_')}_${date.replace(/\//g, '-')}.pdf');
        }
    </script>
</body>
</html>`;
    }

    /**
     * Open report in new tab
     */
    openReport(reportTitle, columns, data, totalEntries) {
        const html = this.generateReportHTML(reportTitle, columns, data, totalEntries);
        const newWindow = window.open('', '_blank');
        newWindow.document.write(html);
        newWindow.document.close();
    }

    /**
     * Generate Dashboard Report
     */
    generateDashboardReport(stats) {
        const columns = ['Metric', 'Value', 'Status'];
        const data = [
            ['Total Users', stats.totalUsers || '0', 'Active'],
            ['Total Plants', stats.totalPlants || '0', 'Available'],
            ['Total Orders', stats.totalOrders || '0', 'Processed'],
            ['Pending Orders', stats.pendingOrders || '0', 'Pending'],
            ['Total Revenue', `₹${stats.totalRevenue || '0'}`, 'Collected'],
            ['Active Feedbacks', stats.totalFeedbacks || '0', 'Received']
        ];

        this.openReport('Report on Dashboard Overview', columns, data, data.length);
    }

    /**
     * Generate Plants Report
     */
    generatePlantsReport(plants) {
        const columns = ['ID', 'Plant Name', 'Category', 'Price', 'Stock', 'Status'];
        const data = plants.map(plant => [
            plant.id,
            plant.name,
            plant.category,
            `₹${plant.price}`,
            plant.stock,
            plant.status === 'active' ? 'Active' : 'Inactive'
        ]);

        this.openReport('Report on Plant Inventory', columns, data, plants.length);
    }

    /**
     * Generate Orders Report
     */
    generateOrdersReport(orders) {
        const columns = ['Order ID', 'Customer Name', 'Email', 'Total Amount', 'Status', 'Order Date'];
        const data = orders.map(order => [
            order.order_number || order.id,
            order.customer_name || order.username || order.user_name,
            order.email || 'N/A',
            `₹${parseFloat(order.total_amount).toFixed(2)}`,
            order.status.toUpperCase(),
            new Date(order.created_at).toLocaleDateString('en-GB')
        ]);

        this.openReport('Report on Orders', columns, data, orders.length);
    }

    /**
     * Generate Users Report
     */
    generateUsersReport(users) {
        const columns = ['ID', 'Full Name', 'Email ID', 'Mobile', 'City', 'State', 'Full Address', 'Registration Date'];
        const data = users.map(user => {
            const city = user.city || 'N/A';
            const state = user.state || 'N/A';
            const fullAddress = user.address || 'N/A';
            const location = city !== 'N/A' && state !== 'N/A' ? `${city}, ${state}` : (city !== 'N/A' ? city : state);
            
            return [
                user.user_id || user.id,
                user.username || user.name,
                user.email,
                user.phone || 'N/A',
                city,
                state,
                fullAddress,
                new Date(user.created_at).toLocaleString('en-GB', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).replace(',', '')
            ];
        });

        this.openReport('Report on User Registration', columns, data, users.length);
    }

    /**
     * Generate Payments Report
     */
    generatePaymentsReport(payments) {
        const columns = ['Order ID', 'Payment ID', 'Customer Name', 'Method', 'UPI App', 'UTR Number', 'Amount', 'Status', 'Payment Date'];
        
        // Get last 10 payments
        const last10Payments = payments.slice(-10).reverse();
        
        const data = last10Payments.map(payment => {
            const isUpi = payment.payment_method === 'online';
            const customerName = payment.username || payment.email || payment.customer_name || 'User #' + payment.user_id;
            return [
                payment.order_id,
                payment.payment_id || 'N/A',
                customerName,
                isUpi ? 'UPI' : 'COD',
                isUpi && payment.upi_app ? payment.upi_app : '-',
                isUpi && payment.upi_transaction_id ? payment.upi_transaction_id : '-',
                `₹${parseFloat(payment.total_amount || payment.amount).toFixed(2)}`,
                (payment.status || payment.payment_status || 'N/A').toUpperCase(),
                payment.payment_completed_at ? new Date(payment.payment_completed_at).toLocaleDateString('en-GB') : new Date(payment.created_at).toLocaleDateString('en-GB')
            ];
        });

        // Calculate total amount
        const totalAmount = last10Payments.reduce((sum, payment) => {
            return sum + parseFloat(payment.total_amount || payment.amount || 0);
        }, 0);

        // Add total row
        data.push([
            '',
            '',
            'TOTAL',
            '',
            '',
            '',
            `₹${totalAmount.toFixed(2)}`,
            '',
            ''
        ]);

        this.openReport('Report on Payment', columns, data, last10Payments.length);
    }

    /**
     * Generate Feedbacks Report
     */
    generateFeedbacksReport(feedbacks) {
        const columns = ['ID', 'User Name', 'Email', 'Rating', 'Review Message', 'Date'];
        const data = feedbacks.map(feedback => [
            feedback.review_id || feedback.id,
            feedback.username || feedback.user_name || 'Anonymous',
            feedback.email || 'N/A',
            `${feedback.rating}/5 ⭐`,
            feedback.review_text || feedback.message || feedback.comment,
            new Date(feedback.created_at).toLocaleDateString('en-GB')
        ]);

        this.openReport('Report on Reviews', columns, data, feedbacks.length);
    }

    /**
     * Generate Settings Report
     */
    generateSettingsReport(settings) {
        const columns = ['Setting Name', 'Value'];
        const data = Object.entries(settings).map(([key, value]) => [
            key.replace(/_/g, ' ').toUpperCase(),
            typeof value === 'object' ? JSON.stringify(value) : value
        ]);

        this.openReport('Report on System Settings', columns, data, data.length);
    }
}

// Initialize global report generator
window.reportGenerator = new ReportGenerator();
