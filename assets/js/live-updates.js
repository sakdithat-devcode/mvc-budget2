(function() {
    // กำหนดความถี่ในการดึงข้อมูล (15 วินาที)
    const POLLING_INTERVAL = 15000;
    let previousCounts = {};
    let isFirstLoad = true;

    function updateBadge(id, count) {
        const badge = document.getElementById(id);
        if (!badge) return;
        
        if (count > 0) {
            badge.textContent = count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }

    function updateNotificationBell(count) {
        const bellIconContainer = document.querySelector('.nav-icon.dropdown-toggle');
        if (!bellIconContainer) return;

        let indicator = document.getElementById('notifIndicator');
        let badgeCount = document.getElementById('notifBadgeCount');

        if (count > 0) {
            // Update or create indicator dot
            if (!indicator) {
                indicator = document.createElement('span');
                indicator.className = 'indicator';
                indicator.id = 'notifIndicator';
                bellIconContainer.appendChild(indicator);
            }

            // Update or create badge in dropdown header
            if (!badgeCount) {
                const headerText = document.querySelector('.notif-dropdown-menu .d-flex.align-items-center.gap-2');
                if (headerText) {
                    badgeCount = document.createElement('span');
                    badgeCount.className = 'badge bg-danger rounded-pill px-2';
                    badgeCount.id = 'notifBadgeCount';
                    badgeCount.style.fontSize = '0.7rem';
                    headerText.appendChild(badgeCount);
                }
            }
            if (badgeCount) {
                badgeCount.textContent = count + ' ใหม่';
            }
        } else {
            if (indicator) indicator.remove();
            if (badgeCount) badgeCount.remove();
        }
    }

    async function fetchPendingCounts() {
        try {
            // Get base path dynamically in case app is hosted in subdirectory
            const basePath = window.location.pathname.split('/views/')[0];
            const apiUrl = basePath + '/actions/api/get_pending_counts.php';

            const response = await fetch(apiUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Cache-Control': 'no-cache'
                }
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                const counts = data.counts;
                
                // อัปเดต Sidebar Badges
                updateBadge('badge-plan_cut_budget', counts.plan_cut_budget);
                updateBadge('badge-plan_borrow_trip', counts.plan_borrow_trip);
                updateBadge('badge-plan_clear_borrow', counts.plan_clear_borrow);
                updateBadge('badge-supply_purchase', counts.supply_purchase);
                updateBadge('badge-supply_borrow', counts.supply_borrow);
                updateBadge('badge-finance_transfer', counts.finance_transfer);
                updateBadge('badge-finance_active_loans', counts.finance_active_loans);
                
                // อัปเดต Notification Bell
                updateNotificationBell(counts.unread_notifications);

                // ตรวจสอบว่าจำเป็นต้อง Auto-reload ตารางในหน้าปัจจุบันหรือไม่
                if (!isFirstLoad) {
                    checkAndReloadCurrentPage(counts);
                }
                isFirstLoad = false;

                // บันทึกค่าไว้เปรียบเทียบรอบถัดไป
                previousCounts = counts;
            }
        } catch (error) {
            console.error('Error fetching live updates:', error);
        }
    }

    function checkAndReloadCurrentPage(newCounts) {
        const pageData = document.body.dataset.page; // e.g. "plan_cut_budget"
        if (!pageData) return;

        if (previousCounts[pageData] !== undefined) {
            let shouldReload = false;
            
            if (pageData === 'director_dashboard') {
                if (newCounts['director_dashboard'] !== previousCounts['director_dashboard'] || 
                    newCounts['director_dashboard_amount'] !== previousCounts['director_dashboard_amount']) {
                    shouldReload = true;
                }
            } else {
                if (newCounts[pageData] > previousCounts[pageData]) {
                    shouldReload = true;
                }
            }

            if (shouldReload) {
                let message = 'มีรายการคำขอใหม่เข้ามา';
                if (pageData === 'plan_cut_budget') message = 'มีคำขอตัดงบประมาณใหม่เข้ามา';
                else if (pageData === 'plan_borrow_trip') message = 'มีคำขออนุมัติยืมไปราชการใหม่เข้ามา';
                else if (pageData === 'plan_clear_borrow') message = 'มีรายการเคลียร์เงินยืมใหม่เข้ามา';
                else if (pageData === 'supply_purchase') message = 'มีคำขอจัดซื้อจัดจ้างใหม่เข้ามา';
                else if (pageData === 'supply_borrow') message = 'มีรายการเคลียร์บิลเงินยืมโครงการใหม่เข้ามา';
                else if (pageData === 'finance_active_loans') message = 'มีรายการขอยืมเงินใหม่เข้ามา';
                else if (pageData === 'finance_transfer') message = 'มีรายการรอโอนเงินเบิกจ่ายใหม่เข้ามา';
                else if (pageData === 'director_dashboard') message = 'มีข้อมูลสถานะการเบิกจ่ายเปลี่ยนแปลง';

                // เช็คว่ามี Modal เปิดค้างอยู่หรือไม่
                const openModal = document.querySelector('.modal.show');
                if (openModal) {
                    showToastNotification(message + ' กรุณารีเฟรชหน้าเว็บเมื่อสะดวก', 'info');
                    return;
                }

                // ถ้ายอดเพิ่มขึ้น (หรือมีการเปลี่ยนแปลงสำหรับผู้บริหาร) และไม่ได้เปิด Modal อยู่ -> โหลดตารางใหม่
                reloadTableContainer(message);
            }
        }
    }

    async function reloadTableContainer(customMessage) {
        const container = document.getElementById('workflowTableContainer');
        if (!container) return;

        try {
            const response = await fetch(window.location.href);
            const htmlText = await response.text();
            
            const parser = new DOMParser();
            const doc = parser.parseFromString(htmlText, 'text/html');
            const newContainer = doc.getElementById('workflowTableContainer');
            
            if (newContainer) {
                container.innerHTML = newContainer.innerHTML;
                
                // ถ้าในหน้ามีฟังก์ชัน bindEvents ต่างๆ ควรถูกเรียกที่นี่
                // เช่น ถ้ามีหน้าต่าง Modal ที่ต้องผูก event ใหม่
                
                showToastNotification(customMessage + ' (อัปเดตตารางอัตโนมัติ)', 'success');
            }
        } catch (error) {
            console.error('Error auto-reloading table:', error);
        }
    }

    function showToastNotification(message, type = 'info') {
        let toastContainer = document.getElementById('live-toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'live-toast-container';
            toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-4';
            toastContainer.style.zIndex = '1090';
            document.body.appendChild(toastContainer);
        }

        const bgClass = type === 'success' ? 'bg-success text-white' : 'bg-primary text-white';
        const icon = type === 'success' ? 'bi-check-circle' : 'bi-info-circle';

        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center ${bgClass} border-0 shadow-lg`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        toastEl.style.borderRadius = '10px';

        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body fw-semibold px-3 py-3">
                    <i class="bi ${icon} me-2 fs-5"></i> ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-3 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;

        toastContainer.appendChild(toastEl);
        
        if (typeof bootstrap !== 'undefined') {
            const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
            
            toastEl.addEventListener('hidden.bs.toast', () => {
                toastEl.remove();
            });
        }
    }

    // เริ่มทำงานเมื่อโหลดหน้าเสร็จ
    document.addEventListener('DOMContentLoaded', () => {
        fetchPendingCounts(); 
        setInterval(fetchPendingCounts, POLLING_INTERVAL);
    });

})();
