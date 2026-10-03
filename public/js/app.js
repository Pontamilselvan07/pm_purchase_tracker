/**
 * Purchase Tracker - Global Application JavaScript
 * Provides:
 * 1. Smart dynamic back-navigation (returns to previous URL/filters/dashboard).
 * 2. Smooth zero-reload AJAX table sorting, filtering, and pagination.
 * 3. Auto-dismissing flash notifications.
 */

document.addEventListener('DOMContentLoaded', () => {
    // -------------------------------------------------------------
    // 1. Smart Dynamic Back / Cancel Navigation
    // -------------------------------------------------------------
    document.addEventListener('click', (e) => {
        const backBtn = e.target.closest('.btn-back-nav, [data-back]');
        if (backBtn) {
            // Check if there is history on the same domain
            const hasHistory = window.history.length > 1;
            const sameOriginReferrer = document.referrer && document.referrer.startsWith(window.location.origin);
            
            if (hasHistory && sameOriginReferrer) {
                e.preventDefault();
                window.history.back();
            }
            // If opened directly or external, fallback href executes naturally
        }
    });

    // -------------------------------------------------------------
    // 2. Zero-Reload Live Table Manager (Sort, Filter, Pagination)
    // -------------------------------------------------------------
    const container = document.querySelector('.container');
    if (!container) return;

    let isFetching = false;

    async function loadTableSlice(url, pushToHistory = true) {
        if (isFetching) return;
        isFetching = true;

        const tableWrapper = document.querySelector('.table-wrapper');

        if (tableWrapper) {
            tableWrapper.style.opacity = '0.5';
            tableWrapper.style.transition = 'opacity 0.15s ease';
            tableWrapper.style.pointerEvents = 'none';
        }

        try {
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                window.location.href = url;
                return;
            }

            const html = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newTableWrapper = doc.querySelector('.table-wrapper');
            const newPaginationBar = doc.querySelector('.pagination-bar');
            const currentWrapper = document.querySelector('.table-wrapper');
            const currentPagination = document.querySelector('.pagination-bar');

            // Update Table Wrapper
            if (currentWrapper && newTableWrapper) {
                currentWrapper.replaceWith(newTableWrapper);
            } else if (!currentWrapper && newTableWrapper) {
                const existingEmpty = document.querySelector('.card');
                if (existingEmpty) existingEmpty.replaceWith(newTableWrapper);
            }

            // Update Pagination Bar
            if (currentPagination && newPaginationBar) {
                currentPagination.replaceWith(newPaginationBar);
            } else if (currentPagination && !newPaginationBar) {
                currentPagination.remove();
            } else if (!currentPagination && newPaginationBar) {
                const updatedTable = document.querySelector('.table-wrapper');
                if (updatedTable) updatedTable.after(newPaginationBar);
            }

            // Update Filter Form values if present
            const newFilterForm = doc.querySelector('form.filter-form');
            const currentFilterForm = document.querySelector('form.filter-form');
            if (currentFilterForm && newFilterForm) {
                currentFilterForm.innerHTML = newFilterForm.innerHTML;
            }

            if (pushToHistory) {
                window.history.pushState({ path: url }, '', url);
            }

        } catch (err) {
            console.error('AJAX table load failed, falling back to full navigation:', err);
            window.location.href = url;
        } finally {
            isFetching = false;
            const updatedWrapper = document.querySelector('.table-wrapper');
            if (updatedWrapper) {
                updatedWrapper.style.opacity = '1';
                updatedWrapper.style.pointerEvents = 'auto';
            }
        }
    }

    // Intercept Clicks ONLY on Sort Headers, Pagination Buttons, and Filter Resets
    document.addEventListener('click', (e) => {
        const link = e.target.closest('thead th a, .pagination-controls a.btn-page, form.filter-form a.btn-cancel');
        if (link && link.getAttribute('href') && !link.getAttribute('href').startsWith('#')) {
            const href = link.getAttribute('href');
            // Only intercept GET queries on current listing pages
            if (href.startsWith('?') || href.includes('/purchases') || href.includes('/settlements') || href.includes('/products') || href.includes('/users')) {
                e.preventDefault();
                const targetUrl = new URL(href, window.location.href).toString();
                loadTableSlice(targetUrl);
            }
        }
    });

    // Intercept Filter Form Submissions ONLY on .filter-form
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('form.filter-form');
        if (form) {
            e.preventDefault();
            const formData = new FormData(form);
            const params = new URLSearchParams();
            
            // Retain sort parameter from current URL if not in form
            const currentParams = new URLSearchParams(window.location.search);
            if (currentParams.has('sort') && !formData.has('sort')) {
                params.set('sort', currentParams.get('sort'));
            }

            for (const [key, val] of formData.entries()) {
                if (val !== '' && val !== null) {
                    params.set(key, val);
                }
            }

            const action = form.getAttribute('action') || window.location.pathname;
            const queryString = params.toString();
            const targetUrl = action + (queryString ? '?' + queryString : '');
            loadTableSlice(targetUrl);
        }
    });

    // Auto-submit filter on dropdown change in .filter-form
    document.addEventListener('change', (e) => {
        const select = e.target.closest('form.filter-form select');
        if (select) {
            const form = select.closest('form');
            if (form) {
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        }
    });

    // Handle Browser Back/Forward buttons smoothly
    window.addEventListener('popstate', () => {
        loadTableSlice(window.location.href, false);
    });

    // -------------------------------------------------------------
    // 3. Auto-dismiss Flash Messages
    // -------------------------------------------------------------
    const flashes = document.querySelectorAll('.flash');
    if (flashes.length > 0) {
        setTimeout(() => {
            flashes.forEach(f => {
                f.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                f.style.opacity = '0';
                f.style.transform = 'translateY(-10px)';
                setTimeout(() => f.remove(), 400);
            });
        }, 3500);
    }
});