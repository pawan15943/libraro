{{-- "Delete all learners" / "Delete library masters": same DELETE endpoints and JSON responses as before, new confirm UI. --}}
<script>
(function () {
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.ax-js-wipe');
        if (!b) return;
        e.preventDefault();
        if (!window.Swal) return;
        Swal.fire({
            title: b.getAttribute('data-title'),
            text: b.getAttribute('data-text'),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: true,
            customClass: { confirmButton: 'swal2-confirm--danger' }
        }).then(function (res) {
            if (!res.isConfirmed) return;
            fetch(b.getAttribute('data-url'), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j }; });
            }).then(function (o) {
                if (o.ok) { window.axToast && axToast('success', o.j.message || 'Deleted.'); setTimeout(function () { location.reload(); }, 900); }
                else { window.axToast ? axToast('error', o.j.message || 'Something went wrong.') : alert(o.j.message || 'Something went wrong.'); }
            }).catch(function () { window.axToast && axToast('error', 'Network error — nothing was changed.'); });
        });
    });
})();
</script>
