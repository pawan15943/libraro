<link rel="stylesheet" href="{{ asset('public/css/settlement-modal.css') }}?v={{ @filemtime(public_path('css/settlement-modal.css')) }}">
<link rel="stylesheet" href="{{ asset('public/css/lb-opmodal.css') }}?v={{ @filemtime(public_path('css/lb-opmodal.css')) }}">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    // After a learner operation succeeds: pages with an in-place refresh (seat map, members list) update over AJAX,
    // every other page reloads exactly as before.
    // Paid more than the bill (docs/LEARNER_ADVANCE.md): show the "advance or higher price?" choice inside
    // scope while there is an extra. Returns 'price' when a higher price is picked, else 'advance'.
    window.lpExtraAs = function (scope, extra, billTotal) {
        var $b = $(scope).find('[data-extra-as]');
        if (!$b.length) return 'advance';
        var on = extra > 0.009;
        $b.prop('hidden', !on);
        if (!on) return 'advance';
        var inr = function (n) { return '₹' + Math.round(n).toLocaleString('en-IN'); };
        $b.find('[data-extra-amt]').text(inr(extra));
        $b.find('[data-extra-total]').text(inr(billTotal + extra));
        return $b.find('input[name="extra_as"]:checked').val() === 'price' ? 'price' : 'advance';
    };
    $(document).on('change', '[data-extra-as] input[name="extra_as"]', function () {
        $(this).closest('form').find('#paid_amount, #new_plan_price2, #total_amount10').first().trigger('input');
    });
    function lpAfterOp() {
        if (typeof window.lpRefresh === 'function') {
            $('.modal.show').modal('hide');
            window.lpRefresh();
        } else {
            location.reload();
        }
    }
    // Learner operation popups share one look (public/css/lb-opmodal.css): icon, title, fields,
    // Cancel + the action. tone 'primary' for a blue action, anything else red.
    const LBM_SPRITE = @json(asset('public/img/lb-icons.svg'));
    function lbmIcon(name, cls) {
        return '<span class="lbm-ic ' + (cls || '') + '"><svg class="lb-i" aria-hidden="true"><use href="' + LBM_SPRITE + '#i-' + name + '"></use></svg></span>';
    }
    function lbmFire(opts, tone) {
        return Swal.fire(Object.assign({
            buttonsStyling: false, reverseButtons: true, showCancelButton: true, cancelButtonText: lpT('Cancel'), focusCancel: true,
            customClass: {
                popup: 'lbm', icon: 'lbm-icon', title: 'lbm-title', htmlContainer: 'lbm-body', actions: 'lbm-acts',
                confirmButton: 'lbm-btn ' + (tone === 'primary' ? 'is-primary' : 'is-danger'), cancelButton: 'lbm-btn',
                validationMessage: 'lbm-valid', input: 'lbm-input', inputLabel: 'lbm-label'
            }
        }, opts));
    }
    // refund fields of delete / close: shown when "Refund money" is chosen
    function lbmRefundFields(paybleRefund) {
        return `
            <div class="lbm-grid">
                <div class="lbm-f is-full">
                    <label>${lpT('Refund')}</label>
                    <select class="lbm-in refundChoice">
                        <option value="">${lpT('Choose')}</option>
                        <option value="with_refund">${lpT('Refund money')}</option>
                        <option value="without_refund">${lpT('No refund')}</option>
                    </select>
                </div>
                <div class="lbm-f refundAmountDiv" style="display:none;">
                    <label>${lpT('Total refund')}</label>
                    <input type="text" class="lbm-in paybleRefund" value="${paybleRefund ?? ''}" readonly>
                </div>
                <div class="lbm-f refundAmountDiv" style="display:none;">
                    <label>${lpT('Refund now')}</label>
                    <input type="text" placeholder="${lpT('Amount')}" class="lbm-in refundAmount digit-only" inputmode="numeric" maxlength="4">
                </div>
                <div class="lbm-f refundAmountDiv" style="display:none;">
                    <label>${lpT('Refund later')}</label>
                    <input type="text" placeholder="${lpT('Amount')}" class="lbm-in pendingRefund digit-only" inputmode="numeric" maxlength="4">
                </div>
                <div class="lbm-f refundAmountDiv" style="display:none;">
                    <label>${lpT('Payment mode')}</label>
                    <select class="lbm-in refundPaymentMode">
                        <option value="">${lpT('Select payment mode')}</option>
                        <option value="1">${lpT('Online')}</option>
                        <option value="2">${lpT('Offline')}</option>
                        <option value="3">${lpT('Pay Later')}</option>
                    </select>
                </div>
                <div class="lbm-f is-full refundAmountDiv" style="display:none;">
                    <label>${lpT('Remark')}</label>
                    <textarea class="lbm-in refundRemark" rows="3" placeholder="${lpT('Optional')}"></textarea>
                </div>
            </div>`;
    }
    // close / delete: the learner's advance (extra paid earlier) has to be refunded or waived (docs/LEARNER_ADVANCE.md)
    function lbmAdvanceFields(amount) {
        if (!(amount > 0)) return '';
        var inr = '₹' + Math.round(amount).toLocaleString('en-IN');
        return `
            <div class="lbm-note is-ok" style="text-align:left"><b>${lpT('Advance :amount', {amount: inr})}</b> — ${lpT('this learner paid :amount more than their bills. Give it back or waive it.', {amount: inr})}</div>
            <div class="lbm-grid">
                <div class="lbm-f">
                    <label>${lpT('Advance :amount', {amount: inr})}</label>
                    <select class="lbm-in advanceAction">
                        <option value="refund">${lpT('Refund :amount', {amount: inr})}</option>
                        <option value="waive">${lpT('Waive (keep it)')}</option>
                    </select>
                </div>
                <div class="lbm-f advanceModeDiv">
                    <label>${lpT('Refund mode')}</label>
                    <select class="lbm-in advanceMode">
                        <option value="2">${lpT('Offline (cash)')}</option>
                        <option value="1">${lpT('Online')}</option>
                    </select>
                </div>
            </div>`;
    }
    // close / delete: unpaid cafeteria orders (docs/ORDERING.md) — only a reminder, it never blocks the close / delete
    function lbmOrderDuesFields(d) {
        if (!d || !(d.amount > 0)) return '';
        var inr = '₹' + Number(d.amount).toLocaleString('en-IN', { maximumFractionDigits: 2 });
        return `
            <div class="lbm-note is-warn" style="text-align:left;margin-bottom:14px"><b>${lpT('Orders :amount unpaid', {amount: inr})}</b> — ${d.count === 1 ? lpT('this learner has not paid for :count order (tea, snacks, print…). It stays in Order Reports to collect.', {count: d.count}) : lpT('this learner has not paid for :count orders (tea, snacks, print…). It stays in Order Reports to collect.', {count: d.count})}
                ${d.link ? `<a href="${d.link}" target="_blank" rel="noopener">${lpT('Collect it now')}</a>` : ''}</div>`;
    }
    function lbmAdvanceValue() {
        var $a = $(Swal.getPopup()).find('.advanceAction');
        if (!$a.length) return { advance_action: '', advance_mode: '' };
        return { advance_action: $a.val(), advance_mode: $a.val() === 'refund' ? $(Swal.getPopup()).find('.advanceMode').val() : '' };
    }
    function lbmRefundToggle() {
        $(Swal.getPopup()).find('.advanceAction').on('change', function () {
            $(Swal.getPopup()).find('.advanceModeDiv').css('display', $(this).val() === 'refund' ? '' : 'none');
        });
        let popup = Swal.getPopup();
        $(popup).find('.refundChoice').on('change', function () {
            $(popup).find('.refundAmountDiv').css('display', $(this).val() === 'with_refund' ? '' : 'none');
        });
    }
    function openLearnerSettlement(learnerId, learnerDetailId) {
        const trigger = $('<a href="javascript:void(0)" class="settlement-learner"></a>');
        trigger.attr('data-id', learnerId);
        trigger.attr('data-learnerdetail', learnerDetailId || '');
        trigger.data('id', learnerId);
        trigger.data('learnerdetail', learnerDetailId || '');
        $('body').append(trigger);
        trigger.trigger('click');
        setTimeout(() => trigger.remove(), 1000);
    }

    function getAjaxMessage(xhr, fallback) {
        return xhr?.responseJSON?.message || xhr?.responseJSON?.error || fallback;
    }

    function showSettlementRequired(xhr, learnerId, learnerDetailId, actionText) {
        const message = getAjaxMessage(xhr, `Please settle this learner before ${actionText}.`);
        const needsSettlement = /pending amount|extra amount|settle/i.test(message || '');
        // shown text: the translated copy when the caller built one, else the (server) message through lpT
        const shownMessage = xhr?.lpMessage || (xhr?.responseJSON?.message || xhr?.responseJSON?.error ? lpT(message) : lpT('Please settle this learner before :action.', {action: lpT(actionText)}));

        if (!needsSettlement) {
            Swal.fire(lpT('Error!'), shownMessage, 'error');
            return;
        }

        lbmFire({
            title: lpT('Settle the account first'),
            iconHtml: lbmIcon('wallet', 'is-info'),
            html: `
                <div class="lbm-note is-bad">${shownMessage}</div>
                <p class="lbm-text">${lpT('Settle the pending or extra amount, then you can :action as usual.', {action: lpT(actionText)})}</p>
            `,
            confirmButtonText: lpT('Settle now')
        }, 'primary').then((result) => {
            if (result.isConfirmed) {
                openLearnerSettlement(learnerId, learnerDetailId);
            }
        });
    }

    $(document).on('click', '.settlement-learner', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        const learnerId = $(this).data('id');
        if (!learnerId) return false;
        const fallbackDetailId = parseInt($(this).data('learnerdetail'), 10) || null;
        let url = "{{ url('library/learners/settlement') }}/" + learnerId;
        if (fallbackDetailId) {
            url += "/" + fallbackDetailId;
        }
        window.location.href = url;
        return false;
    });
    // soft delete Learner 
    $(document).on('click', '.delete-customer', async function () {
        var id = $(this).data('id');
        var learnerDetail = $(this).data('learnerdetail');
        var seat = $(this).data('seat');
        var paybleRefund = parseFloat($(this).data('payblerefund'));

        var url = '{{ route('learners.destroy', ':id') }}';
        url = url.replace(':id', id);
        var detailsUrl = '{{ route("learners.settlement.details", ":id") }}'.replace(':id', id);

        var formId = 'deleteSeat';
        var fieldName = 'seat';
        var newValue = seat;
        var oldValue = seat;

        let advanceAmt = 0, orderDues = null;
        const toDeleteNumber = (value) => {
            const parsed = parseFloat(String(value ?? 0).replace(/,/g, '').trim());
            return Number.isFinite(parsed) ? parsed : 0;
        };

        try {
            const detailsResponse = await $.ajax({ url: detailsUrl, type: 'GET' });
            const detailRows = Array.isArray(detailsResponse?.details) ? detailsResponse.details : [];
            orderDues = detailsResponse?.order_dues || null;
            const pendingTotal = detailRows.reduce((amount, row) => amount + toDeleteNumber(row.pending_amount), 0);
            const extraTotal = detailRows.reduce((amount, row) => amount + toDeleteNumber(row.extra_amount), 0);
            const netAmount = pendingTotal - extraTotal;

            if (netAmount > 0) {
                showSettlementRequired({
                    responseJSON: {
                        message: `This member has a pending amount(${netAmount}). Please settle it before delete`
                    },
                    lpMessage: lpT('This member has a pending amount (:amount). Please settle it before delete', {amount: netAmount})
                }, id, learnerDetail, 'delete');
                return false;
            }

            // advance (extra paid): refunded or waived right here, in the dialog below
            if (netAmount < 0) {
                advanceAmt = Math.abs(netAmount);
            }
        } catch (xhr) {
            Swal.fire(lpT('Error!'), lpT(getAjaxMessage(xhr, 'Unable to check learner settlement details.')), 'error');
            return false;
        }

        lbmFire({
            title: lpT('Delete this booking?'),
            iconHtml: lbmIcon('trash'),
            html: `
                <p class="lbm-text">${lpT('The learner moves to :history. You can bring them back from there any time.', {history: '<b>' + lpT('Learner History') + '</b>'})}</p>
                ${lbmOrderDuesFields(orderDues)}
                ${lbmAdvanceFields(advanceAmt)}
                ${lbmRefundFields(paybleRefund)}
            `,
            confirmButtonText: lpT('Delete'),
            didOpen: lbmRefundToggle,
            preConfirm: () => {
                const refundChoice = $('.refundChoice').val();
                const isRefund = refundChoice === 'with_refund';

                // ⭐ REQUIRED VALIDATION — at least ONE must be selected
                if (!refundChoice) {
                    Swal.showValidationMessage(lpT('Choose refund or no refund.'));
                    return false;
                }
                let refundValue = $('.refundAmount').val();
                let refundAmount = parseFloat(refundValue);

                const remark = $('.refundRemark').val();
                const pendingRefund = parseFloat($('.pendingRefund').val()) || 0;
                const paymentMode = $('.refundPaymentMode').val();


                if (isRefund && (refundValue === "" || isNaN(refundAmount) || refundAmount < 0 || refundAmount > paybleRefund)) {
                    Swal.showValidationMessage(lpT('Please enter a valid refund amount'));
                    return false;
                }
                if (isRefund && refundAmount !== paybleRefund && (pendingRefund < 0 || (pendingRefund+refundAmount) > paybleRefund)) {
                    Swal.showValidationMessage(lpT('Please enter a valid pending refund amount'));
                    return false;
                }
                if (isRefund && !paymentMode) {
                    Swal.showValidationMessage(lpT('Please choose payment mode'));
                    return false;
                }

                return {
                    isRefund: isRefund,
                    paybleRefund: $('.paybleRefund').val(),
                    refundAmount: refundAmount,
                    pendingRefund: $('.pendingRefund').val(),
                    paymentMode: paymentMode,
                    remark: remark,
                    advance: lbmAdvanceValue(),
                };
            }
        }).then((result) => {

            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}',
                        learnerDetail: learnerDetail,
                        payment_mode: result.value.paymentMode,
                        isRefund: result.value.isRefund ? 1 : 0,
                        paybleRefund: result.value.paybleRefund,
                        refundAmount: result.value.refundAmount,
                        pendingRefund: result.value.pendingRefund,
                        remark: result.value.remark,
                        advance_action: result.value.advance.advance_action,
                        advance_mode: result.value.advance.advance_mode
                    },
                    success: function (response) {
                        console.log(response);
                        Swal.fire(lpT('Deleted!'), lpT('Learner has been deleted.'), 'success').then(() => {
                            lpAfterOp();
                        });
                    },
                    error: function (xhr) {
                        showSettlementRequired(xhr, id, learnerDetail, 'delete');
                    }
                });
            }
        });
    });
    // permanent delete Learner 
    $(document).on('click', '.delete-permanent-customer', function () {
        let id = $(this).data('id');
        let learnerDetail = $(this).data('learnerdetail');
        let permanent = '1';
        var seat = $(this).data('seat');
        let url = '{{ route("learners.destroy", ":id") }}'.replace(':id', id);
         var formId = 'deleteSeat';
        var fieldName = 'seat';
        var newValue = seat;
        var oldValue = seat;
        lbmFire({
            title: lpT('Delete for good?'),
            iconHtml: lbmIcon('trash'),
            html: `
                <div class="lbm-note is-bad">${lpT("This removes the learner from the system. It can't be undone.")}</div>
                <div class="lbm-f is-full">
                    <label>${lpT('Past payments')}</label>
                    <select class="lbm-in deleteAllChoice">
                        <option value="">${lpT('Choose')}</option>
                        <option value="1">${lpT('Delete the payments and their revenue')}</option>
                        <option value="0">${lpT('Delete the payments, keep the revenue')}</option>
                    </select>
                </div>
            `,
            confirmButtonText: lpT('Delete for good'),
            preConfirm: () => {
                const choice = $('.deleteAllChoice').val();
                if (choice === '') {
                    Swal.showValidationMessage(lpT('Choose what happens to the past payments.'));
                    return false;
                }
                return { deleteAll: +choice, learnerDetail: learnerDetail };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: '{{ csrf_token() }}',
                        learnerDetail: result.value.learnerDetail,
                        permanent: permanent,
                        deleteAll: result.value.deleteAll
                    },
                    success: function (response) {
                        Swal.fire({
                            title: lpT('Deleted!'),
                            text: lpT('Learner has been Permanent deleted successfully.'),
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            lpAfterOp();
                        });
                    },
                    error: function (xhr) {
                        Swal.fire(lpT('Error!'), lpT('An error occurred while deleting the learner.'), 'error');
                    }
                });
            }
        });
    });

    // Learner Close Plan Form
    $(document).on('click', '.link-close-plan', async function() {
       var learner_id = $(this).data('id');
        var learnerDetail = $(this).data('learnerdetail');
        var paybleRefund = parseFloat($(this).data('payblerefund'));
        var url = '{{ route('learners.close') }}'; // Adjust the route as necessary
        var detailsUrl = '{{ route("learners.settlement.details", ":id") }}'.replace(':id', learner_id);
        var oldValue=this.getAttribute('data-plan_end_date');
        var formId='closeSeat';
        var fieldName='plan_end_date';
        var today = new Date();
        var year = today.getFullYear();
        var month = String(today.getMonth() + 1).padStart(2, '0'); // Months are 0-indexed
        var day = String(today.getDate()).padStart(2, '0');
        var newValue = `${year}-${month}-${day}`;

        let advanceAmt = 0, orderDues = null;
        const toCloseNumber = (value) => {
            const parsed = parseFloat(String(value ?? 0).replace(/,/g, '').trim());
            return Number.isFinite(parsed) ? parsed : 0;
        };

        try {
            const detailsResponse = await $.ajax({ url: detailsUrl, type: 'GET' });
            const detailRows = Array.isArray(detailsResponse?.details) ? detailsResponse.details : [];
            orderDues = detailsResponse?.order_dues || null;
            const pendingTotal = detailRows.reduce((amount, row) => amount + toCloseNumber(row.pending_amount), 0);
            const extraTotal = detailRows.reduce((amount, row) => amount + toCloseNumber(row.extra_amount), 0);
            const netAmount = pendingTotal - extraTotal;

            if (netAmount > 0) {
                showSettlementRequired({
                    responseJSON: {
                        message: `This member has a pending amount(${netAmount}). Please settle it before close`
                    },
                    lpMessage: lpT('This member has a pending amount (:amount). Please settle it before close', {amount: netAmount})
                }, learner_id, learnerDetail, 'close');
                return false;
            }

            // advance (extra paid): refunded or waived right here, in the dialog below
            if (netAmount < 0) {
                advanceAmt = Math.abs(netAmount);
            }
        } catch (xhr) {
            Swal.fire(lpT('Error!'), lpT(getAjaxMessage(xhr, 'Unable to check learner settlement details.')), 'error');
            return false;
        }
       
        lbmFire({
            title: lpT('Close this seat?'),
            iconHtml: lbmIcon('door-closed'),
            html: `
                <p class="lbm-text">${lpT('The plan ends today and the seat becomes free for others.')}</p>
                ${lbmOrderDuesFields(orderDues)}
                ${lbmAdvanceFields(advanceAmt)}
                ${lbmRefundFields(paybleRefund)}
            `,
            confirmButtonText: lpT('Close seat'),
            didOpen: lbmRefundToggle,
            preConfirm: () => {
               const isRefund = $('.refundChoice').val() === 'with_refund';
               const withoutRefundSelected = $('.refundChoice').val() === 'without_refund';
                let refundValue = $('.refundAmount').val();
                let refundAmount = parseFloat(refundValue);
                const remark = $('.refundRemark').val();
                const pendingRefund = parseFloat($('.pendingRefund').val()) || 0;
                const paymentMode = $('.refundPaymentMode').val();

                 // ⭐ REQUIRED VALIDATION — at least ONE must be selected
                if (!isRefund && !withoutRefundSelected) {
                    Swal.showValidationMessage(lpT('Choose refund or no refund.'));
                    return false;
                }
                if (isRefund && (refundValue === "" || isNaN(refundAmount) || refundAmount < 0 || refundAmount > paybleRefund)) {
                    Swal.showValidationMessage(lpT('Please enter a valid refund amount'));
                    return false;
                }
                if (isRefund && refundAmount !== paybleRefund && (pendingRefund < 0 || (pendingRefund+refundAmount) > paybleRefund)) {
                    Swal.showValidationMessage(lpT('Please enter a valid pending refund amount'));
                    return false;
                }
                if (isRefund && !paymentMode) {
                    Swal.showValidationMessage(lpT('Please choose payment mode'));
                    return false;
                }

                return {
                    isRefund: isRefund,
                    paybleRefund: $('.paybleRefund').val(),
                    refundAmount: refundAmount,
                    pendingRefund: $('.pendingRefund').val(),
                    paymentMode: paymentMode,
                    remark: remark,
                    learner_id: learner_id,
                    advance: lbmAdvanceValue(),
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        learner_id: result.value.learner_id,
                        learnerDetail: learnerDetail,
                        payment_mode: result.value.paymentMode,
                        isRefund: result.value.isRefund ? 1 : 0,
                        paybleRefund: result.value.paybleRefund,
                        refundAmount: result.value.refundAmount,
                        pendingRefund: result.value.pendingRefund,
                        remark: result.value.remark,
                        advance_action: result.value.advance.advance_action,
                        advance_mode: result.value.advance.advance_mode
                    },
                    success: function (response) {
                         Swal.fire(lpT('Closed!'), lpT(response.success), 'success').then(() => {
                            lpAfterOp();
                        });
                    },
                    error: function (xhr) {
                        showSettlementRequired(xhr, learner_id, learnerDetail, 'close');
                    }
                });
            }
        });
    });

    $(document).on('click', '.restore-customer', function (e) {
   
        e.preventDefault();
        var learnerDetail = $(this).data('learnerdetail');
        var id = $(this).data('id');
        var formId = 'restoreSeat';
        var fieldName = 'seat';
        var seat = $(this).data('seat');
        var newValue = seat;
        var oldValue = seat;
        var learnerDetailId = $(this).data('learnerdetail');
        var url = "{{ route('learners.restore') }}"; // POST route for restore

        Swal.fire({
            title: lpT('Are you sure?'),
            text: lpT("You are about to restore this learner record."),
            iconHtml: '<i class="fas fa-trash-restore fa-3x" style="color:#3085d6;font-size:40px;"></i>',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#d33',
            confirmButtonText: lpT('Yes, restore it!'),
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        learner_detail_id: learnerDetailId
                    },
                    success: function (response) {
                        if (response.success) {
                            Swal.fire({
                                title: lpT('Restored!'),
                                text: lpT(response.message),
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                lpAfterOp();
                            });
                        } else {
                            Swal.fire({
                                title: lpT('Warning!'),
                                text: lpT(response.message),
                                icon: 'warning'
                            });
                        }
                    },
                    error: function (xhr) {
                        Swal.fire(lpT('Error!'), lpT('An error occurred while restoring the learner.'), 'error');
                    }
                });
            }
        });
    });

        // Get Plan Type seatwise at All Forms wherever is needed
        function getTypeSeatwise(seatId, selectedPlanTypeId = null) {
            
            $('#plan_type_id').empty().append('<option value="">' + lpT('Loading shifts...') + '</option>');
            $.ajax({
                url: '{{ route('gettypeSeatwise') }}',
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "seatNo": seatId,
                    "with_templates": 1,
                },
                dataType: 'json',
                success: function (html) {
                    $("#plan_type_id").empty();
                    if (html && html.length > 0) {
                        let selectedVal = selectedPlanTypeId || null;

                        $("#plan_type_id").append('<option value="">' + lpT('Choose Shift') + '</option>');

                        let hasMatchingShift = false;
                        $.each(html, function(index, planType) {
                            if (planType && planType.id) {
                                let isSelected = (selectedVal && String(planType.id) === String(selectedVal));
                                if (isSelected) {
                                    hasMatchingShift = true;
                                }
                                $("#plan_type_id").append(
                                    $('<option>', { value: planType.id, text: planType.name, selected: isSelected })
                                        .attr('data-mode', planType.booking_mode || 'fixed')
                                        .attr('data-hours', planType.slot_hours || '')
                                );
                            }
                        });

                        if (selectedVal && hasMatchingShift) {
                            $("#plan_type_id").val(selectedVal).trigger('change');
                        } else {
                            $("#plan_type_id").val('').trigger('change');
                        }
                    } else {
                        if (seatId) {
                            $("#plan_type_id").append('<option value="">' + lpT('No shifts available for this seat') + '</option>');
                        } else {
                            $("#plan_type_id").append('<option value="">' + lpT('No shifts available') + '</option>');
                        }
                        $("#plan_type_id").val('').trigger('change');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX error:", status, error); // Log any errors
                    $("#plan_type_id").empty().append('<option value="">' + lpT('Choose Shift') + '</option>');
                }
            });
           
        }


        // auto calculate amount and used at multiple places
    function autoCalculatePaidAmount() {
        var planPrice = parseFloat($('#plan_price_id').val()) || 0;
        var lockerAmount = parseFloat($('#locker_amount_book').val()) || 0;
        var discountRaw = parseFloat($('#discount_amount').val()) || 0;
        var discountType = $('#discountType').val();
        var discountAmt = parseFloat($('#discount_amount2').val()) || 0;
        
        let discountAmount = 0;

        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmount = discountRaw;
        }

        if (discountType !== 'percentage' && discountType !== 'amount') {
            $('#discount_amount').val("");
        }
        
        var autoPaid = planPrice + lockerAmount - discountAmount;
        $('#paid_amount').val(autoPaid);

        var autoPaidnew = 0;
        if (planPrice) {
            autoPaidnew = planPrice;

            if (lockerAmount) {
                autoPaidnew += lockerAmount;
            }

            if (discountAmt) {
                autoPaidnew -= discountAmt;
            } else if (discountAmount) {
                autoPaidnew -= discountAmount;
            }
        }

        
        // console.log('autoPaidnew',autoPaidnew);
        $('#new_plan_price').val(autoPaidnew);
    
        calculatePendingAmount();
    }

        // Calculate Pending Amount on BOOKING FORM
    function calculatePaylaterVisibility(pendingAmount) {
        const $paymentMode = $('#payment_mode');
        if (!$paymentMode.length) return;

        const hasPayLaterOption = $paymentMode.find('option[value="3"]').length > 0;
        const canShowPayLater = Number(pendingAmount) === 0;

        if (!canShowPayLater) {
            if ($paymentMode.val() === '3') {
                $paymentMode.val('');
            }
            $paymentMode.find('option[value="3"]').remove();
            return;
        }

        if (!hasPayLaterOption) {
            $paymentMode.append('<option value="3">' + lpT('Pay Later') + '</option>');
        }
    }

    function calculatePaylaterVisibilityForOperationForm(pendingAmount) {
        let $paymentMode = $('#payment_mode10');
        if (!$paymentMode.length) {
            // reactive form: its select shares the id with the booking drawer's, so scope it to the form
            $paymentMode = $('#reactive [name="payment_mode"]');
        }
        if (!$paymentMode.length) {
            $paymentMode = $('#payment_mode');
        }
        if (!$paymentMode.length) return;

        // reactivate works like the booking form: Pay Later is always offered (the whole bill becomes due)
        if ($paymentMode.closest('#reactive').length) {
            if (!$paymentMode.find('option[value="3"]').length) $paymentMode.append('<option value="3">' + lpT('Pay Later') + '</option>');
            return;
        }

        // "Now" is restricted to Online/Offline only (see
        // syncPaymentModeOptionsForTiming) - Pay Later must never come back,
        // even when the pending amount happens to be 0.
        const timing = $('#refund_pay_timing10').val();
        const hasPayLaterOption = $paymentMode.find('option[value="3"]').length > 0;
        const canShowPayLater = timing !== 'now' && Number(pendingAmount) === 0;

        if (!canShowPayLater) {
            if ($paymentMode.val() === '3') {
                $paymentMode.val('');
            }
            $paymentMode.find('option[value="3"]').remove();
            return;
        }

        if (!hasPayLaterOption) {
            $paymentMode.append('<option value="3">' + lpT('Pay Later') + '</option>');
        }
    }

    // Renew/Upgrade/Change-Plan/Reactive forms use #payment_mode10, except reactive.blade.php
    // which reuses the plain #payment_mode id (see calculatePaylaterVisibilityForOperationForm).
    function getOperationPaymentMode() {
        let $paymentMode = $('#payment_mode10');
        if (!$paymentMode.length) {
            // reactive form: its select shares the id with the booking drawer's, so scope it to the form
            $paymentMode = $('#reactive [name="payment_mode"]');
        }
        if (!$paymentMode.length) {
            $paymentMode = $('#payment_mode');
        }
        return $paymentMode.val();
    }

    function calculatePendingAmount() {
        const planPrice = parseFloat($('#plan_price_id').val()) || 0;
        const paidAmount = parseFloat($('#paid_amount').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount_book').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount').val()) || 0;
        const discountType = $('#discountType').val();
        let discountAmount = 0;

        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else {
            discountAmount = discountRaw;
        }

        const effectivePaid = planPrice+lockerAmount - discountAmount;
        const pendingAmount = effectivePaid-paidAmount;
    
        

        if (!(pendingAmount < 0)) window.lpExtraAs('#seatAllotmentForm', 0, effectivePaid);
        if(pendingAmount > 0){
            $('#pending_amt').html(lpT(':amount stays due · pick the date', {amount: '₹' + Math.round(pendingAmount).toLocaleString('en-IN')}));
        }else if (pendingAmount < 0) {
            // paid more than the bill: the learner's advance, or a higher price when picked (docs/LEARNER_ADVANCE.md)
            const asPrice = window.lpExtraAs('#seatAllotmentForm', -pendingAmount, effectivePaid) === 'price';
            $('#pending_amt').html(asPrice
                ? '<span class="lb-adv-chip">' + lpT('Price :amount', {amount: '₹' + Math.round(paidAmount).toLocaleString('en-IN')}) + '</span> ' + lpT('for this plan')
                : '<span class="lb-adv-chip">' + lpT(':amount advance', {amount: '₹' + Math.round(-pendingAmount).toLocaleString('en-IN')}) + '</span> ' + lpT('adjusts on the next renewal'));
        }else{
            $('#pending_amt').html('');
        }

        calculatePaylaterVisibility(pendingAmount);

        // Due date is ONLY enabled when amount is due or payment mode is Pay Later ('3')
        if (pendingAmount > 0 || $('#seatAllotmentForm select[name="payment_mode"]').val() === '3') {
            $('#due_date').prop('disabled', false).removeAttr('disabled');
            $('#due_date_star_booking').show();
        } else {
            $('#due_date').prop('disabled', true).attr('disabled', 'disabled').val('');
            $('#due_date_star_booking').hide();
            $('#due_date').removeClass('is-invalid');
            $('#due_date_error').text('').hide();
        }
    }

    const _planPriceCache = {};
    const _chargeableDaysCache = {};

    // Get Plan Price at All Forms wherever is needed [booking form,]
    function getPlanPrice(plan_type_id, plan_id, start_date = null) {
        if (!plan_type_id || !plan_id) return;

        // Auto-detect start date if not passed
        if (!start_date) {
            if ($('#plan_start_date').length && $('#plan_start_date').val()) {
                start_date = $('#plan_start_date').val();
            }
        }

        const cacheKey = `${plan_id}_${plan_type_id}_${start_date || ''}`;

        function applyPrice(html) {
            if (html !== undefined && html !== null && html !== '') {
                $('#pending_amt3').html('');
                if ($("#plan_price_id").length) {
                    // data-base keeps the main shift's price; the booking popup adds its extra shifts to it
                    $("#plan_price_id").val(html).attr('data-base', html);
                    autoCalculatePaidAmount();
                    if (typeof window.lbkPriceHook === 'function') window.lbkPriceHook();
                    $("#error-message").hide();
                }
                $("#error-message").hide();
            } else {
                $("#plan_price_id").val("");
                $("#pending_amt").html(lpT("No Plan Price Added Yet."));
                $("#paid_amount").val("");
            }
        }

        if (_planPriceCache.hasOwnProperty(cacheKey)) {
            applyPrice(_planPriceCache[cacheKey]);
            return;
        }

        let data = {
            "_token": "{{ csrf_token() }}",
            "plan_type_id": plan_type_id,
            "plan_id": plan_id
        };

        if (start_date) {
            data.plan_start_date = start_date;
        }

        $.ajax({
            url: '{{ route('getPricePlanwise') }}',
            type: 'GET',
            data: data,
            dataType: 'json',
            success: function(html) {
                _planPriceCache[cacheKey] = html;
                applyPrice(html);
            }
        });
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        const options = { day: '2-digit', month: 'short', year: 'numeric' };
        return date.toLocaleDateString('en-GB', options);
    }

    function addChargeableDays(plan_id, plan_start_date) {
        if (!plan_id || !plan_start_date) return;

        const cacheKey = `${plan_id}_${plan_start_date}`;

        function applyDays(res) {
            if (res.fixedBillingDate == 'true') {
                $('#chargeable_days').text(lpT('Billed for :count Days', {count: res.chargeable_days}));
                $('#chargeable_days10').text(lpT('Billed for :count Days', {count: res.chargeable_days}));
            }
            if (res.fixedBillingDate == 'false') {
                $('#plan_end_date_edit').val(res.end_date);
                $('#end_date_show').text(lpT('End date :date', {date: res.end_date})).attr('data-date', res.end_date);
            }
        }

        if (_chargeableDaysCache.hasOwnProperty(cacheKey)) {
            applyDays(_chargeableDaysCache[cacheKey]);
            return;
        }

        $.ajax({
            url: "{{ route('getChargeableDays') }}",
            type: "GET",
            data: {
                plan_id: plan_id,
                plan_start_date: plan_start_date
            },
            success: function (res) {
                _chargeableDaysCache[cacheKey] = res;
                applyDays(res);
            }
        });
    }

    // Multi-shift booking (docs/ADVANCED_SHIFTS.md): operation forms price the extra shifts with
    // the main shift; a ticked "Remove" drops that shift from the booking.
    function carryParams($form) {
        return {
            learner_id: ($form && $form.length ? $form.find('input[name="learner_id"]').val() : '') || '',
            drop_slot_ids: $form && $form.length ? $form.find('input[name="drop_slot_ids[]"]:checked').map(function () { return this.value; }).get() : []
        };
    }
    function renderCarryShifts(target, shifts) {
        var $t = $(target);
        if (!$t.length) return;
        if (!shifts || !shifts.length) { $t.empty(); return; }
        var esc = function (v) { return $('<i>').text(v == null ? '' : v).html(); };
        var h = '<div class="lp-carry" data-carry-shifts><b>' + lpT('Extra shifts in this booking') + '</b>';
        shifts.forEach(function (s) {
            h += '<label class="lp-carry-row"><input type="checkbox" name="drop_slot_ids[]" value="' + esc(s.id) + '"><span>' + lpT('Remove') + ' · ' + lpT('Seat') + ' ' + esc(s.seat) + ' · ' + esc(s.shift) + '</span></label>';
        });
        $t.html(h + '<small>' + lpT('Kept shifts continue with this booking and are included in the plan price.') + '</small></div>');
    }
    // Operation pages: the "Shifts in this booking" box (learner/partials/extra-shifts-carry) sits
    // under the plan price row, follows the main shift select, and the select can't take a shift
    // that overlaps a kept extra shift on the same seat.
    function carryOverlap(a, b) {
        if (!a || !b) return false;
        var m = function (t) { var x = /^(\d{1,2}):(\d{2})/.exec(t || ''); return x ? (+x[1]) * 60 + (+x[2]) : null; };
        var s1 = m(a[0]), e1 = m(a[1]), s2 = m(b[0]), e2 = m(b[1]);
        if (s1 === null || e1 === null || s2 === null || e2 === null) return false;
        if (e1 <= s1) e1 += 1440;
        if (e2 <= s2) e2 += 1440;
        for (var o = -1440; o <= 1440; o += 1440) if (s1 < e2 + o && e1 > s2 + o) return true;
        return false;
    }
    function paintCarryShifts() {
        var $box = $('[data-carry-shifts][data-times]').first();
        if (!$box.length) return;
        var times = $box.data('times') || {}, $sel = $('select#plan_type_id10'), main = String($('#plan_type_id10').val() || '');
        if ($sel.length && main) {
            $box.find('[data-carry-main-name]').text($sel.find('option:selected').text().trim());
            $box.find('[data-carry-main-time]').text((times[main] || [])[2] || '');
        }
        var kept = $box.find('[data-carry-slot]').filter(function () {
            return $(this).attr('data-same-seat') === '1' && !$(this).find('input[name="drop_slot_ids[]"]').is(':checked');
        }).map(function () { return $(this).attr('data-pt'); }).get();
        $sel.find('option').each(function () {
            var v = String(this.value || '');
            if (!v) return;
            var $o = $(this);
            if ($o.attr('data-label') === undefined) $o.attr('data-label', $o.text().trim());
            var clash = v !== main && kept.some(function (pt) { return carryOverlap(times[v], times[pt]); });
            $o.prop('disabled', clash).text($o.attr('data-label') + (clash ? ' (' + lpT('overlaps a shift in this booking') + ')' : ''));
        });
    }
    $(function () {
        var $box = $('[data-carry-shifts][data-times]').first();
        if (!$box.length) return;
        var $row = $('#plan_price10').closest('.row');
        if ($row.length) $box.insertAfter($row);
        $('label[for="plan_price10"]').contents().filter(function () { return this.nodeType === 3 && this.nodeValue.trim(); }).first().replaceWith(lpT('Plan Price (all shifts)') + ' ');
        paintCarryShifts();
    });
    $(document).on('change', 'select#plan_type_id10', paintCarryShifts);
    $(document).on('change', 'input[name="drop_slot_ids[]"]', paintCarryShifts);
    $(document).on('change', 'input[name="drop_slot_ids[]"]', function () {
        if ($(this).closest('form').is('#upgradeForm')) {
            $('#plan_type_id_renew').trigger('change');
        } else if ($('#plan_type_id10').val() && $('#plan_id10').val()) {
            getPlanPriceAmount($('#plan_type_id10').val(), $('#plan_id10').val(), $('#start_date10').val());
        }
    });

    // change plan and upgrade
    function getPlanPriceAmount(plan_type_id10, plan_id10, plan_start_date10){
        if (!plan_type_id10 || !plan_id10) {
            $("#plan_price10").empty();
            $("#total_amount10").empty();
            return;
        }

        const carry = carryParams($('#plan_price10').closest('form'));
        const cacheKey = `op_${plan_id10}_${plan_type_id10}_${plan_start_date10 || ''}_${carry.learner_id}_${carry.drop_slot_ids.join('-')}`;

        function applyOperationPrice(html) {
            if (html !== undefined && html !== null && html !== '') {
                $('#pending_amt10').html('');
                // data-base keeps the loaded price; public/js/lb-opshift.js adds the shifts added on the page
                $("#plan_price10").val(html).attr('data-base', html);
                if (typeof window.lopExtrasHook === 'function') window.lopExtrasHook();
                calculatePaidAmount();
                $("#error-message").hide();
            } else {
                $("#plan_price10").val("");
                $("#pending_amt10").html(lpT("No Plan Price Added Yet."));
                $("#total_amount10").val("");
            }
        }

        if (_planPriceCache.hasOwnProperty(cacheKey)) {
            applyOperationPrice(_planPriceCache[cacheKey]);
            return;
        }

        $.ajax({
            url: '{{ route('getPricePlanwise') }}',
            type: 'GET',
            data: {
                "_token": "{{ csrf_token() }}",
                "plan_type_id": plan_type_id10,
                "plan_id": plan_id10,
                "plan_start_date": plan_start_date10,
                "learner_id": carry.learner_id,
                "drop_slot_ids": carry.drop_slot_ids,
            },
            dataType: 'json',
            success: function(html) {
                _planPriceCache[cacheKey] = html;
                applyOperationPrice(html);
            }
        });
    }

    function lockerAmountGet(plan_id10){
        $.get("{{ route('locker.price') }}", { plan_id: plan_id10 })
        .done(function(json) {
            $('#locker_amount10').val(json.price);
            calculatePaidAmount();
        })
        .fail(function() {
            $('#locker_amount10').val('').prop('readonly', true);
            calculatePaidAmount();
        });
    }

    // Change plan / edit plan / upgrade: checks before the form goes (docs: learner operations).
    // Returns the first problem as [field id, message], or null.
    window.lpCheckPlanForm = function () {
        var type = $('input[name="payment_type"]').val();
        var diffFlow = type === 'CHANGE PLAN' || type === 'EDIT';
        if ($('#plan_id10').length && !$('#plan_id10').val() && type !== 'EDIT') return ['plan_id10', lpT('Choose a plan.')];
        if ($('#plan_type_id10').length && !$('#plan_type_id10').val() && type !== 'EDIT') return ['plan_type_id10', lpT('Choose a shift.')];
        if (!(parseFloat($('#plan_price10').val()) > 0) && $('#plan_price10').length && type !== 'EDIT') return ['plan_price10', lpT('This plan has no price for the chosen shift. Set its price first.')];
        if (!$('#payment_mode10').val()) return ['payment_mode10', lpT('Choose the payment mode.')];
        if (diffFlow) {
            var total = parseFloat($('#total_amount10').val()) || 0, prev = parseFloat($('#previous_amount10').val()) || 0;
            if (Math.round(total - prev) !== 0 && !$('#refund_pay_timing10').val()) return ['refund_pay_timing10', lpT('Choose when to settle the difference.')];
            if ($('#pending_amt_error').attr('data-over') === '1') return ['diffrence_amount10', $('#pending_amt_error').text()];
        } else {
            var paid = $('#total_amount10').val();
            if ($('#payment_mode10').val() !== '3' && (paid === '' || isNaN(parseFloat(paid)))) return ['total_amount10', lpT('Enter the amount being collected now.')];
        }
        return null;
    };
    window.lpPlanFormGuard = function (e) {
        var bad = window.lpCheckPlanForm();
        if (!bad) return true;
        e.preventDefault();
        e.stopImmediatePropagation();
        var $f = $('#' + bad[0]);
        $f.addClass('is-invalid');
        var msg = bad[1];
        if (window.lpToast) lpToast(msg, 'error'); else if (window.toastr) toastr.error(msg); else alert(msg);
        var box = $f.closest('.lop-chips').length ? $f.closest('.lop-chips')[0] : ($f.is(':visible') ? $f[0] : $f.closest('.plan-card')[0]);
        if (box && box.scrollIntoView) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    };
    $(document).on('input change', '#plan_id10, #plan_type_id10, #payment_mode10, #refund_pay_timing10, #diffrence_amount10, #total_amount10', function () { $(this).removeClass('is-invalid'); });
    // runs before every other submit handler of the plan operation pages (capture phase)
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.closest || !f.closest('.lop') || !f.querySelector('input[name="payment_type"]')) return;
        if (['CHANGE PLAN', 'EDIT', 'RENEW', 'UPGRADE'].indexOf(f.querySelector('input[name="payment_type"]').value) === -1) return;
        window.lpPlanFormGuard(e);
    }, true);

    // Renew / upgrade / reactivate page: the part of the learner's advance that pays this bill (0 when unticked
    // or for change plan / edit, which bill the same booking again)
    function pageAdvanceUsed(total) {
        var bal = parseFloat($('#advance_balance10').val()) || 0;
        var type = $('input[name="payment_type"]').val();
        if (!(bal > 0) || !$('#use_advance10').is(':checked') || type === 'CHANGE PLAN' || type === 'EDIT') return 0;
        return Math.max(0, Math.min(bal, total));
    }
    $(document).on('change', '#use_advance10', function () { calculatePaidAmount(); calculatePending(parseFloat($('#total_amount10').val()) || 0); });

    function calculatePaidAmount() {
        const planPrice = parseFloat($('#plan_price10').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount10').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount10').val()) || 0;
        const discountType = $('#discountType10').val();
        const previous_pending = parseFloat($('#previous_pending10').val()) || 0; 
        
    
        
        var discountAmount = 0;

        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmount = discountRaw;
        }

        if (discountType !== 'percentage' && discountType !== 'amount') {
            $('#discount_amount10').val("");
        }
            
        const autoPaid = planPrice + lockerAmount - discountAmount;
        const advUsed = pageAdvanceUsed(autoPaid + previous_pending);
        $('#pageAdvance [data-adv="use"]').text('− ₹' + Math.round(advUsed).toLocaleString('en-IN'));
        // reactivate: pay later keeps "Paying now" at 0
        const isReactive = $('input[name="payment_type"]').val() === 'REACTIVE';

        if (!(isReactive && $('#total_amount10').prop('readonly'))) {
            $('#total_amount10').val(Math.round(Math.max(0, autoPaid - advUsed) ?? 0));
        }

        // -------- Different Logic for CHANGE PLAN vs RENEW/UPGRADE ----------
        const paymentType = $('input[name="payment_type"]').val(); // hidden field already in form

        if (paymentType === 'CHANGE PLAN' || paymentType === 'EDIT') {
            // CHANGE PLAN and EDIT share the exact same diff/pending/refund math in
            // LearnerOperationService, so both get the same "show positive, submit signed" UI.
            const previous_amount = parseFloat($('#previous_amount10').val()) || 0;
            const difference = autoPaid - previous_amount;

            const sign = difference < 0 ? -1 : 1;
            $('#diffrence_amount10')
                .attr('data-sign', sign)
                .attr('data-full-diff', difference)
                .val(Math.round(Math.abs(difference)));
            $('#diffrence_amount_label10').text((difference < 0 ? lpT("Amount to Refund") : lpT("Amount to pay")) + " *");

            // Pay Later ignores the diffrence amount and defers the whole gap (see
            // LearnerOperationService), so keep Pending in sync even though the
            // diffrence field is hidden and can't fire its own 'input' event.
            if ($('#refund_pay_timing10').val() === 'later') {
                applyPayLaterPending(difference);
            }
        } else {
            // For RENEW / UPGRADE -> always fresh total, no difference calc
            $('#diffrence_amount10').val('');
            // reactivate: keep "stays due" in step with every price / locker / discount change
            if (isReactive) calculatePending(parseFloat($('#total_amount10').val()) || 0);
        }
    }
    // reactivate: the plan price is editable (as on the booking form)
    $(document).on('input', '#reactive #plan_price10', function () { calculatePaidAmount(); });
    window.lpReactiveRecalc = function () { calculatePaidAmount(); };

    // When refund_pay_timing = 'later', the entire difference is owed/refunded later, so Pending
    // must equal the full difference. Pay Later also hides the diffrence_amount input
    // entirely - unlike the "Now" path, which nets the entered diffrence_amount against effective.
    function applyPayLaterPending(difference) {
        $('#pending_amt10').val(Math.round(Math.abs(difference)));
        $('#pending_amt_error').html('');
        // Pay Later always needs a due date, regardless of pending amount.
        const shouldBeReadonly = (difference == 0 && getOperationPaymentMode() !== '3');
        if (shouldBeReadonly) {
            $('#due_date10').attr('readonly', 'readonly').prop('readonly', true);
            if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                $('#due_date10')[0]._flatpickr.set('clickOpens', false);
            }
        } else {
            $('#due_date10').removeAttr('readonly').prop('readonly', false);
            if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                $('#due_date10')[0]._flatpickr.set('clickOpens', true);
            }
        }

        if (difference < 0) {
            $('#pending_amt10').prev('label').text(lpT("Pending Refund Amount") + " *");
            $('#refund_pay_timing_label10').text(lpT("When do you want to refund this amount") + " *");
            $('#refund_pay_timing10 option[value="now"]').text(lpT('Refund now')); $('#refund_pay_timing10 option[value="later"]').text(lpT('Refund later'));
        } else {
            $('#pending_amt10').prev('label').text(lpT("Pending Amount") + " *");
            $('#refund_pay_timing_label10').text(lpT("When do you want to pay this amount") + " *");
            $('#refund_pay_timing10 option[value="now"]').text(lpT('Pay now')); $('#refund_pay_timing10 option[value="later"]').text(lpT('Pay later'));
        }
    }

    function calculatePending(paid_val) {
        const planPrice = parseFloat($('#plan_price10').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount10').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount10').val()) || 0;
        const discountType = $('#discountType10').val();
        const previous_amount10 = parseFloat($('#previous_amount10').val()) || 0;
        const previous_pending = parseFloat($('#previous_pending10').val()) || 0; 

        discountAmount =0;
        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmount = discountRaw;
        }

        const effectivePaid = planPrice+lockerAmount - discountAmount + previous_pending - pageAdvanceUsed(planPrice + lockerAmount - discountAmount + previous_pending);


        let pendingAmount;
        let overLimit = false;
        const paymentType = $('input[name="payment_type"]').val();
        if (paymentType === 'CHANGE PLAN' || paymentType === 'EDIT') {
            // Mirrors LearnerOperationService (same branch handles both CHANGE PLAN and EDIT):
            // the new total is compared against what was already paid - previous_pending
            // belonged to the old, now-superseded transaction and isn't carried forward.
            // diffrence_amount (paid_val) only settles part of that gap right now; whatever's
            // left over is the pending/pending-refund amount.
            const newTotal = planPrice + lockerAmount - discountAmount;
            const totalDifference = newTotal - previous_amount10;

            if (totalDifference < 0) {
                const totalRefundOwed = Math.abs(totalDifference);
                const refundedNow = Math.min(Math.abs(paid_val), totalRefundOwed);
                pendingAmount = -(totalRefundOwed - refundedNow);
                overLimit = Math.abs(paid_val) > totalRefundOwed;
            } else {
                const paidNow = Math.max(0, paid_val);
                pendingAmount = totalDifference - paidNow;
                overLimit = paidNow > totalDifference;
            }
            $('#pending_amt10').val(Math.round(Math.abs(pendingAmount)));
        } else {
            // RENEW / UPGRADE / REACTIVE. Paying more than the bill is allowed: the extra is the learner's
            // advance or, when picked, a higher price for this plan (docs/LEARNER_ADVANCE.md)
            pendingAmount = effectivePaid - paid_val;
            const extraNow = Math.max(0, -pendingAmount);
            const extraAs = window.lpExtraAs($('#total_amount10').closest('form'), extraNow, effectivePaid);
            pendingAmount = Math.max(0, pendingAmount);
            overLimit = false;
            $('#pending_amt10').val(pendingAmount);
        }

        $('#pending_amt_error').attr('data-over', overLimit ? '1' : '');
        if (overLimit) {
            $('#pending_amt_error').html(lpT("Can't be more than :amount — the difference for the new plan.", {amount: '₹' + Math.round(Math.abs(planPrice + lockerAmount - discountAmount - previous_amount10)).toLocaleString('en-IN')}));
            $('#due_date10').attr('readonly', 'readonly').prop('readonly', true);
            if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                $('#due_date10')[0]._flatpickr.set('clickOpens', false);
            }
        }else{
            const extraPaid = (paymentType === 'CHANGE PLAN' || paymentType === 'EDIT') ? 0 : Math.max(0, (parseFloat(paid_val) || 0) - effectivePaid);
            const extraPrice = extraPaid > 0 && $('#total_amount10').closest('form').find('[data-extra-as]:not([hidden]) input[name="extra_as"]:checked').val() === 'price';
            $('#pending_amt_error').html(extraPaid > 0
                ? '<span class="lb-adv-chip">' + (extraPrice ? lpT('Price :amount', {amount: '₹' + Math.round(effectivePaid + extraPaid).toLocaleString('en-IN')}) : lpT(':amount advance', {amount: '₹' + Math.round(extraPaid).toLocaleString('en-IN')})) + '</span>'
                : '');
            if(pendingAmount != 0 || getOperationPaymentMode() === '3'){
                $('#due_date10').removeAttr('readonly').prop('readonly', false);
                if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                    $('#due_date10')[0]._flatpickr.set('clickOpens', true);
                }
            } else {
                $('#due_date10').attr('readonly', 'readonly').prop('readonly', true);
                if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                    $('#due_date10')[0]._flatpickr.set('clickOpens', false);
                }
            }
        }
        if (pendingAmount < 0) {
        $('#pending_amt10').prev('label').text(lpT("Pending Refund Amount") + " *");
        $('#refund_pay_timing_label10').text(lpT("When do you want to refund this amount") + " *");
            $('#refund_pay_timing10 option[value="now"]').text(lpT('Refund now')); $('#refund_pay_timing10 option[value="later"]').text(lpT('Refund later'));
        } else {
            $('#pending_amt10').prev('label').text(lpT("Pending Amount") + " *");
            $('#refund_pay_timing_label10').text(lpT("When do you want to pay this amount") + " *");
            $('#refund_pay_timing10 option[value="now"]').text(lpT('Pay now')); $('#refund_pay_timing10 option[value="later"]').text(lpT('Pay later'));
        }
        calculatePaylaterVisibilityForOperationForm(pendingAmount);


    }
    // Show Form Errors
    function showFormErrors(errors) {
        $(".is-invalid").removeClass("is-invalid");
        $(".invalid-feedback").remove();

        $.each(errors, function(key, value) {
            const field = $("[name='" + key + "']");
            field.addClass("is-invalid");
            field.after('<div class="invalid-feedback">' + value[0] + '</div>');
        });
    }
   
    $(document).ready(function() {
        const toggleHiddenFields = @json(toggleHideField());
         // Swap Seat Check Seat Booking Status On Swap Seat Page
        $('#new_seat_id').on('change', function(event) {
            event.preventDefault();
            var new_seat_id = $(this).val();
            var user_id = $('#user_id').val();
            var plan_type_id = $('#swap_plan_type_id').val();
            $('#swap_status').html('<span style="color: #64748b; font-size: 0.88rem;"><i class="fa-solid fa-spinner fa-spin me-1"></i> ' + lpT('Checking seat availability...') + '</span>');
            
            if (new_seat_id && user_id) {
                $.ajax({
                    url: '{{ route('getSeatStatus') }}',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    },
                    type: 'GET',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "new_seat_id": new_seat_id,
                        "user_id": user_id,
                        "plan_type_id": plan_type_id
                    },
                    dataType: 'json',
                    success: function(html) {
                        if(html == 1) {
                            $('#swap_status').html('<h4 style="color:green !important;">' + lpT('Seat is Available to swap.') + '</h4>');
                            if (typeof window.setSubmitButtonState === 'function') {
                                window.setSubmitButtonState(true);
                            } else {
                                $("#swapsubmit").prop('disabled', false).removeAttr('disabled').css({ 'pointer-events': 'auto', 'opacity': '1', 'cursor': 'pointer' });
                            }
                        }else if(html == 2) {
                            $('#swap_status').html('<h4 style="color:red !important;">' + lpT('Seat is already booked for future, currently not available to swap.') + '</h4>');
                            if (typeof window.setSubmitButtonState === 'function') {
                                window.setSubmitButtonState(false);
                            } else {
                                $("#swapsubmit").prop('disabled', true).attr('disabled', 'disabled').css({ 'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed' });
                            }
                        }else {
                            $('#swap_status').html('<h4 style="color:red !important;">' + lpT('Not Available') + '</h4>');
                            if (typeof window.setSubmitButtonState === 'function') {
                                window.setSubmitButtonState(false);
                            } else {
                                $("#swapsubmit").prop('disabled', true).attr('disabled', 'disabled').css({ 'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed' });
                            }
                        }
                    },
                    error: function() {
                        $('#swap_status').html('<h4 style="color:red !important;">' + lpT('Error checking seat availability.') + '</h4>');
                        if (typeof window.setSubmitButtonState === 'function') {
                            window.setSubmitButtonState(false);
                        } else {
                            $("#swapsubmit").prop('disabled', true).attr('disabled', 'disabled').css({ 'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed' });
                        }
                    }
                });
            } else {
                var searchInput = document.getElementById('seat_search_input');
                if (searchInput && (searchInput.value.trim().toLowerCase() === 'general seat' || searchInput.value.trim().toLowerCase() === lpT('General Seat').toLowerCase())) {
                    $('#swap_status').html('<h4 style="color:green !important;">' + lpT('General Seat (Unreserved) is selected.') + '</h4>');
                    if (typeof window.setSubmitButtonState === 'function') {
                        window.setSubmitButtonState(true);
                    } else {
                        $("#swapsubmit").prop('disabled', false).removeAttr('disabled').css({ 'pointer-events': 'auto', 'opacity': '1', 'cursor': 'pointer' });
                    }
                } else {
                    $('#swap_status').html('');
                    if (typeof window.setSubmitButtonState === 'function') {
                        window.setSubmitButtonState(false);
                    } else {
                        $("#swapsubmit").prop('disabled', true).attr('disabled', 'disabled').css({ 'pointer-events': 'none', 'opacity': '0.5', 'cursor': 'not-allowed' });
                    }
                }
            }
        });
       
         // Set a Default Payment Date in Dob Field in Booking form
        document.addEventListener("DOMContentLoaded", function() {
            var paidDateInput = document.getElementById('paid_date');
            if (paidDateInput && !paidDateInput.value) { 
                var today = new Date().toISOString().split('T')[0]; 
                paidDateInput.value = today;
            }
        });

         // Set Default Date in DOB

        if (!$('#dob').val()) {
            $('#dob').val('2010-01-01');
        }

         // Set Default Date in DOB end
        var today = new Date();
        var formattedDate = today.toISOString().split('T')[0]; // Format as YYYY-MM-DD
        $('#plan_start_date').val(formattedDate); 


        // For Booking Popup form

        // In Booking form manage Genral or Normal Seat 
        $('.noseat_popup, .first_popup').on('click', function (e) {
            var currentBranch = @json(getCurrentBranch());
          
            if (!currentBranch || currentBranch == 0) {
                alert(lpT("Please select a branch first."));
                return false; 
            }
            
            var seatId = $(this).data('id') || $(this).attr('data-id');
            var seatNo = $(this).data('seat_no') || $(this).attr('data-seat_no');
            var planTypeId = $(this).data('plan_type_id') || $(this).attr('data-plan_type_id') || $('#shift_id').val() || '';
            var seatDisplayMap = @json(
                collect(generateSeatNumbers())->mapWithKeys(function($seat) {
                    // If floor info exists, show "floor-seat (floor name)"
                    if (!empty($seat['floor']) && !empty($seat['floor_name'])) {
                        return [$seat['main'] => $seat['floor'] . ' (' . $seat['floor_name'] . ')'];
                    } else {
                        // Fallback: show main seat number
                        return [$seat['main'] => $seat['main']];
                    }
                })
            );
               
  
            if (seatNo || seatId) {
                var seatDisplay = seatDisplayMap[seatNo] ?? seatNo;
                $('#seat_no').val(seatNo);
                $('#seat_id').val(seatId);
                $('#seat_no_head').text(lpT('Book Seat No.:') + ' ' + seatDisplay).attr('data-seat', seatDisplay);
                $('#general_seat').val('no').trigger('change');
                // Hide the seat select fields (visually only)
                $('#seat_id').closest('.col-lg-6').hide();
                $('#general_seat').closest('.col-lg-6').hide();

            } else if (toggleHiddenFields.includes('12')) {

                $('#seat_no_head').text(lpT('Booking Form')).removeAttr('data-seat');
                $('#general_seat').val('no').trigger('change');

            } else {

                $('#seat_no_head').text(lpT('Booking Form')).removeAttr('data-seat');
                @can('has-permission', 'General Seat Booking')
                    $('#general_seat').val('yes').trigger('change');
                @else
                    // User does NOT have permission → force NO and hide YES option
                    $('#general_seat').val('no').trigger('change');

                    // Hide the "yes" option from the dropdown
                    $('#general_seat option[value="yes"]').hide();
                @endcan

                // Show seat fields
                $('#seat_id').closest('.col-lg-6').show();
                $('#general_seat').closest('.col-lg-6').show();
            }


            
            $('#seatAllotmentModal').modal('show');
            if ($('#general_seat').val() === 'yes') {
                getTypeSeatwise('', planTypeId); 
                $('#general_seat').val('yes');
            } else if (seatId) {
                getTypeSeatwise(seatId, planTypeId); 
            } else {
                getTypeSeatwise($('#seat_id').val() || '', planTypeId);
            }         
        });
       
        // Enable / Disable Seat No Field on Booking Form
        $('#general_seat').on('change', function () {
            if ($(this).val() === 'no') {
                $('#seat_id').prop('disabled', false);
                // a seat opened from the seat map is in #seat_no before its option is in the list
                var currentSeat = $('#seat_id').val() || $('#seat_no').val() || '';
                refreshAvailableSeats(currentSeat);
                $('#seat_no').val(currentSeat);
                if (currentSeat) {
                    getTypeSeatwise(currentSeat);
                } else {
                    $('#plan_type_id').empty().append('<option value="">' + lpT('Choose Seat First') + '</option>');
                }
            } else {
                $('#seat_id').val('').prop('disabled', true);
                $('#seat_no').val('');
                getTypeSeatwise('');
            }
        });


        // OnChange of Seat No Dropdown get PlanType in Booking Form
        $('#seat_id').on('change', function () {
            let newSeatId = $(this).val();
            $('#seat_no').val(newSeatId);
            if (newSeatId) {
                getTypeSeatwise(newSeatId);
            } else {
                $('#plan_type_id').empty().append('<option value="">' + lpT('Choose Seat First') + '</option>');
            }
            $('#paid_amount').val("");
        });

        const _lockerPriceCache = {};

        // Manage Locker in Booking Form
        $('#toggleFieldCheckbox2, #plan_id3').on('change', function () {
            var needLocker = $('#toggleFieldCheckbox2').val();
            var planId     = $('#plan_id3').val();
            var planTypeID = $('#plan_type_id').val();
            
            if (needLocker === 'yes') {
                $('#locker_no').removeAttr('readonly');
                var cacheKey = `${planId}_${planTypeID}`;
                if (_lockerPriceCache.hasOwnProperty(cacheKey)) {
                    $('#locker_amount_book').val(_lockerPriceCache[cacheKey]);
                    autoCalculatePaidAmount();
                } else {
                    $.get("{{ route('locker.price') }}", { plan_id: planId, plan_type_id: planTypeID })
                    .done(function(json) {
                        _lockerPriceCache[cacheKey] = json.price;
                        $('#locker_amount_book').val(json.price);
                        autoCalculatePaidAmount(); 
                    })
                    .fail(function() {
                        $('#locker_amount_book').val('').prop('readonly', true);
                        autoCalculatePaidAmount(); 
                    });
                }
            } else {
                $('#locker_amount_book').attr('readonly', true);
                $('#locker_no').attr('readonly', true);
                $('#discount_amount').val('');
                $('#locker_amount_book').val('');
                $('#locker_no').val('');
                autoCalculatePaidAmount(); 
            }
        });

        // Onchange of Plantype get Plan Price in Booking Form
        $('#plan_type_id').on('change', function(event) {
            var plan_type_id = $(this).val();
            var plan_id = $('#plan_id3').val() || $('#plan_id').val() || $('#plan_id2').val() || $('#plan_id4').val() || $('#change_plan_plan_id').val();
            
            if (plan_type_id && plan_id) {
                getPlanPrice(plan_type_id, plan_id);
            } else {
                $("#plan_price_id").val('');
                autoCalculatePaidAmount();
            }
        });

        $('#plan_start_date').on('change', function(event) {
            var plan_start_date = $(this).val();
            var plan_id = $('#plan_id3').val() || $('#plan_id').val();
            var plan_type_id = $('#plan_type_id').val();
            if (plan_type_id && plan_id) {
                getPlanPrice(plan_type_id, plan_id, plan_start_date);
            }
            if (plan_id && plan_start_date) {
                addChargeableDays(plan_id, plan_start_date);
            }
        });

        // If user manually updates paid_amount, update pending as well [booking form]
        $('#paid_amount').on('input', calculatePendingAmount);

        $('#discountType').on('change', function () {
            const type = $(this).val();
            if (type === 'percentage') {
                $('#typeVal').text('%');
            } else if (type === 'amount') {
                $('#typeVal').text('INR');
            } else {
                $('#typeVal').text('INR / %');
            }
            autoCalculatePaidAmount(); // Recalculate if type changes
        });

        // Used in various Booking form
        $('#discount_amount').on('input', function () {
            autoCalculatePaidAmount(); // Recalculate if amount changes
        });

        // Select Discount Type in Booking Form nad enable/disable amout field

        function toggleDiscountAmount() {
            if ($('#discountType').val()) {
                $('#discount_amount').prop('disabled', false);
            } else {
                $('#discount_amount').prop('disabled', true).val('');
            }
        }

        function toggleIdProofFile() {
            if ($('#id_proof_name').val()) {
                $('#id_proof_file').prop('disabled', false);
            } else {
                $('#id_proof_file').prop('disabled', true).val('');
            }
        }

        // Bind events
        $('#discountType').on('change', toggleDiscountAmount);
        $('#id_proof_name').on('change', toggleIdProofFile);

        // Initial state check
        toggleDiscountAmount();
        toggleIdProofFile();

    });

    // Unlock the due date the moment Pay Later is picked, even if there's no pending amount.
    $(document).on('change', '#seatAllotmentForm select[name="payment_mode"]', function() {
        calculatePendingAmount();
    });

    // Auto-clear due_date validation errors on input/change for Booking and Renew
    $(document).on('input change', '#due_date', function() {
        if ($(this).val()) {
            $(this).removeClass('is-invalid');
            $('#due_date_error').text('').hide();
        }
    });

    $(document).on('input change', '#due_date2', function() {
        if ($(this).val()) {
            $(this).removeClass('is-invalid');
            $('#due_date2_error').text('').hide();
        }
    });

    // Real-time dynamic seat refresh for Booking Form (filters out fully booked seats)
    function refreshAvailableSeats(selectedSeat) {
        $.ajax({
            url: '{{ route("getAvailableSeats") }}',
            type: 'GET',
            // seats where only an advanced shift (fixed hours / direct booking) still fits count too
            data: { with_templates: 1 },
            dataType: 'json',
            success: function(seats) {
                if (!Array.isArray(seats)) return;
                // the seat picked on the seat map stays picked even when the list leaves it out
                var keep = (selectedSeat !== undefined && selectedSeat !== null && selectedSeat !== '') ? String(selectedSeat) : '';
                if (keep && !seats.some(function (s) { return String(s.main) === keep; })) {
                    seats = seats.concat([{ main: keep, display: keep }]);
                }

                var $select = $('#seat_id');
                var currentVal = (selectedSeat !== undefined && selectedSeat !== null && selectedSeat !== '') ? String(selectedSeat) : (String($select.val() || ''));

                if (window.seatChoices) {
                    var choiceList = [
                        { value: '', label: lpT('Choose Seat No.'), selected: !currentVal, disabled: false }
                    ];
                    seats.forEach(function(s) {
                        choiceList.push({
                            value: String(s.main),
                            label: String(s.display),
                            selected: String(s.main) === currentVal
                        });
                    });
                    window.seatChoices.clearStore();
                    window.seatChoices.setChoices(choiceList, 'value', 'label', true);
                    if (currentVal) {
                        window.seatChoices.setChoiceByValue(currentVal);
                    }
                } else {
                    $select.empty().append('<option value="">' + lpT('Choose Seat No.') + '</option>');
                    seats.forEach(function(s) {
                        var isSel = String(s.main) === currentVal ? ' selected' : '';
                        $select.append('<option value="' + s.main + '"' + isSel + '>' + s.display + '</option>');
                    });
                }
            }
        });
    }

    $(document).on('shown.bs.modal', '#seatAllotmentModal', function() {
        calculatePendingAmount();
        if ($('#general_seat').val() === 'no') {
            refreshAvailableSeats($('#seat_id').val() || $('#seat_no').val());
        }
    });

    $(document).on('shown.bs.modal', '#seatAllotmentModal3', function() {
        calculatePendingAmountRenew();
    });

    // Calendar icon click triggers native date picker (like DOB)
    $(document).on('click', '.booking-date-icon', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $group = $(this).closest('.booking-date-group');
        var $input = $group.find('input');
        if (!$input.length) {
            $input = $(this).siblings('input');
        }
        if (!$input.length || $input.prop('disabled')) return;

        var el = $input[0];
        if (el && typeof el.showPicker === 'function') {
            try {
                el.showPicker();
                return;
            } catch (err) {}
        }

        $input.focus().trigger('click');
    });

    // Same fix for Renew/Upgrade/Change-Plan/Reactive forms (due_date10).
    $(document).on('change', '#payment_mode10, #payment_mode', function() {
        if (!$('#due_date10').length) {
            return;
        }
        if (getOperationPaymentMode() === '3') {
            $('#due_date10').removeAttr('readonly').prop('readonly', false);
            if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                $('#due_date10')[0]._flatpickr.set('clickOpens', true);
            }
        } else {
            var currentPending = parseFloat($('#pending_amt10').val()) || 0;
            if (currentPending > 0) {
                $('#due_date10').removeAttr('readonly').prop('readonly', false);
                if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                    $('#due_date10')[0]._flatpickr.set('clickOpens', true);
                }
            } else {
                $('#due_date10').attr('readonly', 'readonly').prop('readonly', true);
                if ($('#due_date10')[0] && $('#due_date10')[0]._flatpickr) {
                    $('#due_date10')[0]._flatpickr.set('clickOpens', false);
                }
            }
        }
    });
  
     // Book Learner Seat Form 
    $(document).on('submit', '#seatAllotmentForm', function(event) {
        event.preventDefault();
        var formData = new FormData(this);
        var seat_no = $('#seat_no').val();
        var seat_id = $('#seat_id').val();
        var name = $('#name').val();
        var mobile = $('#mobile').val();
        var email = $('#email').val();
        var dob = $('#dob').val();
        var plan_id = $('#plan_id3').val();
        var plan_type_id = $('#plan_type_id').val();
        var plan_start_date = $('#plan_start_date').val();
        var id_proof_name = $('#id_proof_name').val();
        var payment_mode = $('#payment_mode').val();
        var id_proof_file = $('#id_proof_file').length ? $('#id_proof_file')[0].files[0] : null;
        var plan_price_value = parseFloat($('#plan_price_id').val()) || 0;
        var paidAmountRaw = ($('#paid_amount').val() || '').trim();
        var paid_amount = paidAmountRaw === '' ? NaN : parseFloat(paidAmountRaw);
        var locker_amount = parseFloat($('#locker_amount_book').val()) || 0;
        var due_date = $('#due_date').val();
        var locker_no = $('#locker_no').val();
        var sended_message_type = $('#sended_message_type').val();
        var errors = {};
        var discountRaw = parseFloat($('#discount_amount').val()) || 0;
        var discountType = $('#discountType').val();
        var discount_amount = 0; 

        if (discountType === 'percentage') {
            discount_amount = ((plan_price_value + locker_amount) * discountRaw) / 100; // This assigns to `discount_amount`, which is NOT defined above
        } else if(discountType === 'amount'){
            discount_amount = discountRaw;
        }


        if (!name) {
            errors.name = lpT('Full Name is required.');
        }

        if (!mobile) {
            errors.mobile = lpT('Mobile number is required.');
        } else if (!/^\d{10}$/.test(mobile)) {
            errors.mobile = lpT('Mobile number must be exactly 10 digits.');
        }

        if (email) {
            if (!/^[\w.-]+@([\w-]+\.)+[\w-]{2,4}$/.test(email)) {
                errors.email = lpT('Please enter a valid email address.');
            }
        }

        if (!plan_id) {
            errors.plan_id3 = lpT('Plan is required.');
        }

        if (!plan_type_id) {
            errors.plan_type_id = lpT('Plan Type is required.');
        }

        if (!plan_start_date) {
            errors.plan_start_date = lpT('Plan Start Date is required.');
        }

        if (!payment_mode) {
            errors.payment_mode = lpT('Payment Mode is required.');
        }

        const effectiveTotal = (plan_price_value + locker_amount - discount_amount);
        const pendingFromUi = effectiveTotal - (isNaN(paid_amount) ? 0 : paid_amount);

        if (payment_mode === '3') {
            if (pendingFromUi !== 0) {
                errors.pending_amt = lpT('For Pay Later, pending amount must not be sent from request.');
            }

            if (!$('#due_date').prop('disabled') && !due_date) {
                errors.due_date = lpT('Due Date is required when Payment Mode is Pay Later.');
            }
        } else {
            if (paidAmountRaw === '' || isNaN(paid_amount)) {
                errors.paid_amount = lpT('Final Payable Amount is required.');
            }

            // more than the total is the learner's advance (docs/LEARNER_ADVANCE.md), not an error

            if (!errors.paid_amount && !$('#due_date').prop('disabled') && !due_date && (paid_amount != effectiveTotal)) {
                errors.due_date = lpT('Due Date is required.');
            }
        }

        if ($('#due_date').prop('disabled')) {
            formData.delete('due_date');
        }
        
        // Remove previous errors
        $(".is-invalid").removeClass("is-invalid");
        $(".invalid-feedback:not(.booking-date-error-msg)").remove();
        $("#due_date_error").text('').hide();
        
        // Show new errors
        if (Object.keys(errors).length > 0) {
            $.each(errors, function(key, value) {
                var inputField = $("#" + key);
                inputField.addClass("is-invalid");
                if (key === 'due_date') {
                    $('#due_date_error').text(value).show();
                } else {
                    inputField.after('<div class="invalid-feedback">' + value + '</div>');
                }
            });
            return;
        }
        // console.log('formData');
        var general_seat = $('#general_seat').val();
        const toggleVal = $('#toggleFieldCheckbox3').val();
        if (toggleVal !== undefined) {
            formData.append('toggleFieldCheckbox', toggleVal);
        }

        $.ajax({
            url: '{{ route('learners.store') }}',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                
                if (response.success && response.done_url) {
                    window.location.href = response.done_url;
                } else if (response.success) {
                    Swal.fire({
                        title: lpT('Success!'),
                        text: lpT('Form submission successful'),
                        icon: 'success',
                        timer: 2000,
                        confirmButtonText: lpT('OK')
                    }).then(() => {
                        // Seat map / members list refresh their own data over AJAX; other pages reload as before
                        if (typeof window.lpRefresh === 'function') {
                            $('#seatAllotmentModal').modal('hide');
                            window.lpRefresh();
                        } else {
                            location.reload(true); // Force reload from the server
                        }
                    });
                } else if (response.errors) {
                    $(".is-invalid").removeClass("is-invalid");
                    $(".invalid-feedback").remove();
                    $("#error-message").hide();
                    $.each(response.errors, function(key, value) {
                        var inputField = $("input[name='" + key + "'], select[name='" + key + "']");
                        inputField.addClass("is-invalid");
                        inputField.after('<div class="invalid-feedback">' + value[0] + '</div>');
                    });
                }else if (response.error) {
                    $("#error-message").text(response.message).show();
                    $("#success-message").hide();
                } else {
                    $("#error-message").text(response.message).show();
                    $("#success-message").hide();
                }
            },
            error: function(xhr, status, error) {
    
                if (xhr.status === 422) {
                    var response = xhr.responseJSON;
                    
                    if (response.error) {
                        $("#error-message").text(response.message).show();
                        $("#success-message").hide();
                    }else if (response.errors && response.errors.email){
                        $('#email-error').text(response.errors.email[0]);
                    } else if (response.errors) {
                        $(".is-invalid").removeClass("is-invalid");
                        $(".invalid-feedback").remove();
                        $("#error-message").hide();

                        $.each(response.errors, function(key, value) {
                            var inputField = $("input[name='" + key + "'], select[name='" + key + "']");
                            inputField.addClass("is-invalid");
                            inputField.after('<div class="invalid-feedback">' + value[0] + '</div>');
                        });
                    }
                } else {
                    $("#error-message").text(lpT('Something went wrong. Please try again.')).show();
                    $("#success-message").hide();
                }
            }
        });
    });


    // change plan and plan type(upgrade) and reactive and Edit

    $(document).ready(function() {
    
        const plan_id10 = $('#plan_id10').val();
        const plan_type_id10 = $('#plan_type_id10').val();
        var plan_start_date10=$('#start_date10').val();
        var payment_type_operation=$('#payment_type_operation').val();
        if(payment_type_operation =='REACTIVE' || payment_type_operation =='UPGRADE'){
            getPlanPriceAmount(plan_type_id10,plan_id10,plan_start_date10);
            // calculatePaidAmount();
        }
        
        if(payment_type_operation =='CHANGE PLAN' || payment_type_operation =='REACTIVE' || payment_type_operation =='EDIT' || payment_type_operation =='UPGRADE'){
            addChargeableDays(plan_id10,plan_start_date10);
        }
        
        var lockerCheck= $('#toggleFieldCheckbox10').val();
        
    
        if(lockerCheck== 'yes'){
            $('#locker_no10').attr('readonly', false);
        
        }

        if($('#discountType10').val() == 'percentage' || $('#discountType10').val() == 'amount'){
            $('#discount_amount10').attr('readonly', false);
        }else{
            $('#discount_amount10').attr('readonly', true);
            
        }


   
    });

    // start new according change plan and plan type(upgrade) and reactive and edit
    // on plan change-total change,price change, locker amount change
    // on plan type change-total change,price change
    // on locker yes -total change, locker amount ,locker no
    // on discount type change -total change, red text change
    // on total input change-pending get, due date on, 

    // diffrence amount - hidden , change plan show
    // diffrence amount on change-change plan


    $('#plan_id10').on('change', function(event) {
        event.preventDefault();
        const plan_id10 = $(this).val();
        const plan_type_id10 = $('#plan_type_id10').val();
        var lockerCheck= $('#toggleFieldCheckbox10').val();
        var plan_start_date10=$('#start_date10').val();
        console.log('plan_id10',plan_id10);
        console.log('plan_type_id10',plan_type_id10);
        console.log('plan_start_date10',plan_start_date10);
        if(plan_type_id10 && plan_id10){
            getPlanPriceAmount(plan_type_id10,plan_id10,plan_start_date10);
            calculatePaidAmount();
            if(lockerCheck== 'yes'){
                lockerAmountGet(plan_id10);
            }
            
        }else{
            $("#plan_price10").val('');
        }
        addChargeableDays(plan_id10,plan_start_date10);
    });
    $('#plan_type_id10').on('change', function(event) {
        
        event.preventDefault();
    
        const plan_type_id10 = $(this).val();
        const plan_id10 = $('#plan_id10').val();
        var lockerCheck= $('#toggleFieldCheckbox10').val();
        var plan_start_date10=$('#start_date10').val();
        if(plan_type_id10 && plan_id10){
            getPlanPriceAmount(plan_type_id10,plan_id10,plan_start_date10);
            calculatePaidAmount();
        if(lockerCheck== 'yes'){
                lockerAmountGet(plan_id10);
            }
        }else{
            $("#plan_price10").val('');
        }
        addChargeableDays(plan_id10,plan_start_date10);
    });
    $('#toggleFieldCheckbox10').on('change', function () {
        
        var needLocker = $(this).val();
        const plan_id10 = $('#plan_id10').val();

        if (needLocker === 'yes') {
            $('#locker_no10').removeAttr('readonly');
            lockerAmountGet(plan_id10)
            
        } else {
            $('#locker_amount10').attr('readonly', true);
            $('#locker_no10').attr('readonly', true);
            $('#locker_amount10').val(0);
            
            
        }
        calculatePaidAmount();
        $('#pending_amt10').val("");
    });
    $('#discountType10').on('change', function (){
        const type = $(this).val();
        if (type === 'percentage') {
            $('#typeVal10').text('%');
            $('#discount_amount10').attr('readonly', false);
        } else if (type === 'amount') {
            $('#typeVal10').text('INR');
            $('#discount_amount10').attr('readonly', false);
        } else {
            $('#typeVal10').text('INR / %');
            $('#discount_amount10').attr('readonly', true);
        }
        calculatePaidAmount(); 
        $('#pending_amt10').val("");
        
    });
    $('#discount_amount10').on('input', function () {
        calculatePaidAmount(); 
    });
    $('#total_amount10').on('input', function () {
        calculatePending($(this).val());   
    });

    $('#diffrence_amount10').on('input', function () {
        const paymentType = $('input[name="payment_type"]').val();
        if (paymentType === 'CHANGE PLAN' || paymentType === 'EDIT') {
            const sign = parseFloat($(this).attr('data-sign')) || 1;
            const absVal = Math.abs(parseFloat($(this).val()) || 0);
            calculatePending(sign * absVal);
        } else {
            calculatePending($(this).val());
        }
    });

    // Now -> Payment Mode restricted to Online/Offline, Amount to pay/refund field shown.
    // Later -> Payment Mode restricted to Pay Later only, Amount to pay/refund field hidden
    // and the full difference is folded into Pending/Pending Refund Amount instead (Pay
    // Later ignores diffrence_amount server-side, see LearnerOperationService).
    function syncPaymentModeOptionsForTiming(timing) {
        const $paymentMode = $('#payment_mode10');
        if (!$paymentMode.length) {
            return;
        }

        if (timing === 'later') {
            $paymentMode.html('<option value="3" selected>' + lpT('Pay Later') + '</option>');
        } else if (timing === 'now') {
            // Keep the current selection if it's still valid for "Now"
            // (Online/Offline) - e.g. on page load after a validation
            // error redisplay where old('payment_mode') was already 1/2.
            const currentMode = $paymentMode.val();
            const preserved = (currentMode === '1' || currentMode === '2') ? currentMode : '';
            $paymentMode.html(
                '<option value="">' + lpT('Select Payment Mode') + '</option>' +
                '<option value="1"' + (preserved === '1' ? ' selected' : '') + '>' + lpT('Online') + '</option>' +
                '<option value="2"' + (preserved === '2' ? ' selected' : '') + '>' + lpT('Offline') + '</option>'
            );
        }
    }

    // Sync once on load in case refund_pay_timing was already selected via
    // old() on a validation-error redisplay - otherwise Payment Mode would
    // keep its full unrestricted option list until the user re-touches
    // the timing dropdown. Only the option list is synced here; amount
    // recalculation stays change-only since it's already correct from PHP.
    syncPaymentModeOptionsForTiming($('#refund_pay_timing10').val());

    $('#refund_pay_timing10').on('change', function () {
        const timing = $(this).val();
        const $diffField = $('#diffrence_amount10');
        const $diffCol = $diffField.closest('.diff-amount-col, .form-group, .col-lg-4');

        syncPaymentModeOptionsForTiming(timing);

        if (timing === 'later') {
            $diffCol.hide();
            const fullDiff = parseFloat($diffField.attr('data-full-diff')) || 0;
            applyPayLaterPending(fullDiff);
        } else if (timing === 'now') {
            $diffCol.show();
            const sign = parseFloat($diffField.attr('data-sign')) || 1;
            const absVal = Math.abs(parseFloat($diffField.val()) || 0);
            calculatePending(sign * absVal);
        }
    });

    $('#start_date10').on('change', function(event) {
        var plan_start_date10 = $(this).val();
        var plan_id10 = $('#plan_id10').val();
        var plan_type_id10 = $('#plan_type_id10').val();
         var lockerCheck= $('#toggleFieldCheckbox10').val();

         if(plan_type_id10 && plan_id10){
            getPlanPriceAmount(plan_type_id10,plan_id10,plan_start_date10);
            calculatePaidAmount();
            if(lockerCheck== 'yes'){
                lockerAmountGet(plan_id10);
            }
            
        }else{
            $("#plan_price10").val('');
        }
        addChargeableDays(plan_id10,plan_start_date10);
        
    });

    // end

    // Get Plan Type at All Forms wherever is needed { renew dashboard}
    function fetchPlanTypesRenew(seat_no, user_id,learner_detail_id) {
        
        if ((seat_no && user_id) || learner_detail_id) {
            $.ajax({
                url: '{{ route('gettypePlanwise') }}',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "seat_no": seat_no,
                    "user_id": user_id,
                    "learner_detail_id": learner_detail_id,
                },
                dataType: 'json',
                success: function (html) {
                   
                    $("#plan_type_id_renew").empty(); 
                    $("#plan_id2").empty(); 

                    if (html[0]) {
                        $.each(html[0], function (key, value) {
                            $("#plan_type_id_renew").append('<option value="' + key + '">' + value + '</option>');
                        });
                    } else {
                        $("#plan_type_id_renew").append('<option value="">' + lpT('Choose') + '</option>');
                    }
                    

                    if (html[1]) {
                            $.each(html[1], function (key, value) {
                            $("#plan_id2").append('<option value="' + key + '">' + value + '</option>');
                        });
                    }

                    if (html[5]){
                        $("#plan_price_id2").val(html[5]);      
                    }
                    if (html[6] && html[6].fixedBillingDate==true) {
                        
                        $("#chargeable_days_renew").text(lpT('Billed for :count Days', {count: html[6].chargeable_days}));  
                    }

                    if(html[3]){
                        $("#locker_amount2").val(html[3].locker_amount);  
                        $("#discount_amount3").val(html[3].discount_amount);  
                        $("#new_plan_price").val(html[3].discount_amount);  

                        if (html[3].locker_amount && parseFloat(html[3].locker_amount) > 0) {
                            $("#locker").val('yes');
                            $("#locker_amount2").val(html[3].locker_amount);
                            
                        } else {
                            $("#locker").val('no');
                            $("#locker_amount2").val('');
                            
                        }

                        if (html[3].discount_amount && parseFloat(html[3].discount_amount) > 0) {
                            $("#discount_type").val('amount');
                            $("#discount_amount3").val(html[3].discount_amount);
                        } else {
                            $("#discount_type").val('');
                            $("#discount_amount3").val('');
                        }
                    }
                    if (html[4]){
                        // locker dropdown (branch locker series): the learner's own locker is not in the free list
                        if (window.lbLockerEnsure) window.lbLockerEnsure('#locker_no2', html[4].locker_no);
                        $("#locker_no2").val(html[4].locker_no);
                        if(html[4].locker_no){
                        $("#locker_no2").removeAttr('readonly');
                        }      
                    }
                    // earlier dues are added to the renewal total; always set, so a previous learner's dues never stay
                    $("#previous_pending").val(parseInt(parseFloat(html[7]) || 0));
                    // [8] advance paid earlier: offered (ticked) when there is one
                    var advBal = Math.max(0, parseFloat(html[8]) || 0);
                    $('#advance_balance').val(advBal);
                    $('#use_advance_renew').prop('checked', true);
                    $('#renewAdvance').prop('hidden', !(advBal > 0)).find('[data-adv="bal"]').text('₹' + Math.round(advBal).toLocaleString('en-IN'));

                  
                    
                    popupautoCalculatePaidAmount(); 
                },
                error: function (xhr, status, error) {
                    console.error("AJAX error:", status, error); // Log any errors
                }
            });
        } else {
            $("#plan_type_id_renew").empty();
            $("#plan_type_id_renew").append('<option value="">' + lpT('Choose Shift') + '</option>');
        }
    }
    // Unified Helper to populate Seat Modal (seatAllotmentModal2) info fields
    function populateSeatModalInfo(html) {
        var proof = lpT('Other');
        if (html.id_proof_name == 1) {
            proof = lpT('Aadhar');
        } else if (html.id_proof_name == 2) {
            proof = lpT('Driving License');
        }

        var paymentmode = lpT('Pay Later');
        if (html.payment_mode == 1) {
            paymentmode = lpT('Online');
        } else if (html.payment_mode == 2) {
            paymentmode = lpT('Offline');
        }

        function safeFormatDate(dStr) {
            if (!dStr || dStr === 'null' || dStr === '0000-00-00') return '';
            if (typeof formatDate === 'function') {
                try {
                    var f = formatDate(dStr);
                    if (f && f !== 'Invalid Date' && f.indexOf('NaN') === -1) return f;
                } catch (e) {}
            }
            try {
                var d = new Date(dStr);
                if (!isNaN(d.getTime())) {
                    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                }
            } catch (e) {}
            return dStr;
        }

        var sDate = safeFormatDate(html.plan_start_date);
        var eDate = safeFormatDate(html.plan_end_date);
        var jDate = safeFormatDate(html.join_date);

        // Populate base/hidden elements for downstream scripts (renewal calculations, etc.)
        $('#paymentmode').text(paymentmode);
        $('#proof').text(proof);
        $('#planName').text(html.plan_name || '');
        $('#planTypeName').text(html.plan_type_name || '');
        $('#joinOn').text(jDate);
        $('#startOn').text(sDate);
        $('#endOn').text(eDate);
        $('#price').text(html.plan_price_id || '');
        $('#seat_name').text(html.seat_no || '');
        
        var timingStr = '—';
        if (html.hours && html.start_time && html.end_time) {
            timingStr = lpT(':hours Hours (:from to :to)', {hours: html.hours, from: html.start_time, to: html.end_time});
        } else if (html.start_time && html.end_time) {
            timingStr = lpT(':from to :to', {from: html.start_time, to: html.end_time});
        } else if (html.hours) {
            timingStr = lpT(':hours Hours', {hours: html.hours});
        }
        $('#planTiming').text(timingStr);

        // 1. Subscription (Plan Type + Plan Name matching Learner List: e.g. First Half (1 MONTH))
        var subText = '—';
        if (html.plan_type_name && html.plan_name) {
            subText = html.plan_type_name + ' (' + html.plan_name + ')';
        } else if (html.plan_type_name) {
            subText = html.plan_type_name;
        } else if (html.plan_name) {
            subText = html.plan_name;
        }
        // Multi-shift booking: list every seat and shift
        if (html.multi_shifts) {
            subText = lpT(':count shifts:', {count: html.multi_count}) + ' ' + html.multi_shifts + (html.plan_name ? ' (' + html.plan_name + ')' : '');
            $('#seat_name').text(html.multi_seats || html.seat_no || '');
        }
        $('#subscriptionDisplay').text(subText);

        // 2. Plan Duration (Start Date to End Date matching Learner List: e.g. 17 Sept 2026 to 16 Oct 2026)
        var durationText = '—';
        if (sDate && eDate) {
            if (html.frozen_status == 1) {
                durationText = lpT(':from to Frozen', {from: sDate});
            } else {
                durationText = lpT(':from to :to', {from: sDate, to: eDate});
            }
        } else if (sDate) {
            durationText = lpT('From :date', {date: sDate});
        } else if (eDate) {
            durationText = lpT('Until :date', {date: eDate});
        }
        $('#planDurationDisplay').text(durationText);

        // 3. Plan Price & Mode (e.g. ₹1000 (Online))
        var priceVal = (html.plan_price_id !== undefined && html.plan_price_id !== null && html.plan_price_id !== '') ? '₹' + html.plan_price_id : '';
        var priceModeText = (priceVal && paymentmode) ? (priceVal + ' (' + paymentmode + ')') : (priceVal || paymentmode || '—');
        $('#planPriceModeDisplay').text(priceModeText);
    }

    // Used in View Details Popup on Seat Assignment Page
    $(document).on('click', '.second_popup', function() {
        $('#upgrade, #modalBtnRenew, #modalBtnUpgradePlan, #modalBtnChangePlan, #modalBtnEditPlan, #headerEditPlanBtn, #modalBtnSettlement, #modalBtnReactive').hide();
        $('#modalOpContainer').html('<div class="py-2 text-center text-muted small w-100" id="modalOpLoadingPlaceholder"><i class="fa-solid fa-spinner fa-spin me-1"></i> ' + lpT('Loading actions...') + '</div>');
        $('#subscriptionDisplay, #planDurationDisplay, #planPriceModeDisplay, #planTiming').html('<i class="fa-solid fa-spinner fa-spin text-muted" style="font-size: 0.72rem;"></i>');
        var userId = $(this).data('userid');
        var seatId = $(this).data('id');
        var seatNo=$(this).data('seat_no');
        $('#user_id').val(userId);
        $('#seatAllotmentModal2').modal('show');
        
        if (userId) {
            $.ajax({
                url: '{{ route('learners.show')}}',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": userId,
                },
                dataType: 'json',
                success: function(html) {
                    $('#learner_detail_id').val(html.learner_detail_id);
                    $('#owner').text(html.name);
                    $('#learner_dob').text(html.dob);

                    if(html.email){
                        $('#learner_email').text(html.email);
                    }
                    
                    $('#learner_mobile').text(html.mobile);

                    // Populate combined fields and base elements
                    populateSeatModalInfo(html);

                    if(html.seat_no){
                        $('#seat_details_info').html(
                            lpT('Booking Details of Seat No. :') + ' ' +
                            html.floor_seat_no + 
                            ' <span class="badge rounded-pill bg-danger">' + html.overdue + '</span> ' +
                            '<span class="badge rounded-pill" style="background-color: #18225f; color: #ffffff;">' + html.pending + '</span>'
                        );
                    }else{
                        $('#seat_details_info').text(lpT('Booking Details of Seat No. :') + ' ' + lpT('General'));
                    }
                    
                    $('#extendday').html(html.seat_status);

                    // Apply Seat Map Action Menu Conditional Rules
                    if (typeof window.setupSeatMapModalActionRules === 'function') {
                        window.setupSeatMapModalActionRules(html);
                    } else if (typeof setupSeatMapModalActionRules === 'function') {
                        setupSeatMapModalActionRules(html);
                    }
                }
            });
        }

    });

    // For those Seats that are in extend period to re-new that  
    $('#upgrade').on('click', function() {
        $("#update_plan_id").trigger('change');
        var user_id = $('#user_id').val();
        var learner_detail_id = $('#learner_detail_id').val();
        var seat_no = $('#seat_name').text().trim();
        var endOnDate = $('#endOn').text().trim();
        var plan_id=$('#update_plan_id').val();
        
        // Hide the first modal
        $('#seatAllotmentModal2').modal('hide');

        // Update the fields in the second modal
        $('#update_plan_end_date').val(endOnDate);
        $('#update_seat_no').val(seat_no);
        $('#update_user_id').val(user_id);
        var seatDisplayMap = @json(
            collect(generateSeatNumbers())->mapWithKeys(function($seat) {
                // If floor info exists, show "floor-seat (floor name)"
                if (!empty($seat['floor']) && !empty($seat['floor_name'])) {
                    return [$seat['main'] => $seat['floor'] . ' (' . $seat['floor_name'] . ')'];
                } else {
                    // Fallback: show main seat number
                    return [$seat['main'] => $seat['main']];
                }
            })
        );
        if(seat_no){
            const seatDisplay = seatDisplayMap[seat_no] ?? seat_no;
                $('#seat_number_upgrades').text(lpT('Renew Seat No.:') + ' '  + seatDisplay);
        }else{
                $('#seat_number_upgrades').text(lpT('Renew Seat No.:') + ' GEN');
        }
        
        $.ajax({
            url: '{{ route('learners.show')}}',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
            },
            type: 'GET',
            data: {
                "_token": "{{ csrf_token() }}",
                "id": user_id,
            },
            dataType: 'json',
            success: function(html) {
                console.log(html);
                $('#learner_uid').text(html.learner_no);
                $('#learner_name').text(html.name);
                $('#learner_mobilepop').text(html.mobile || lpT('Not provided'));
                lrnWho(html);
                // $('#learner_email').text(html.email);
                $('#no_expiry_renew').val(html.no_expiry ? '1' : '0');
                renderCarryShifts('#renewCarryShifts', html.extra_shifts);

            }
        });
        // Show the second modal
        $('#seatAllotmentModal3').modal('show');
        fetchPlanTypesRenew(seat_no,user_id,learner_detail_id);
    });


    // For those Seats that are in extend period to re-new that  
    $(document).on('click', '.renew_extend', function(){
        var user_id = $(this).data('user');
        var seat_no = $(this).data('seat_no');
        var end_date = $(this).data('end_date');
        var learner_detail_id = $(this).data('learner_detail');
        console.log("uuser",user_id);
        console.log("seat_no",seat_no);
        console.log("end_date",end_date);
        console.log("learner_detail_id",learner_detail_id);
        // learner detail fetch
            $.ajax({
                url: '{{ route('learners.show')}}',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": user_id,
                },
                dataType: 'json',
                success: function(html) {
                    console.log(html);
                    $('#learner_uid').text(html.learner_no);
                    $('#learner_name').text(html.name);
                    $('#learner_mobilepop').text(html.mobile || lpT('Not provided'));
                    lrnWho(html);
                    // $('#learner_email').text(html.email);
                    $('#no_expiry_renew').val(html.no_expiry ? '1' : '0');
                    renderCarryShifts('#renewCarryShifts', html.extra_shifts);

                }
            });
        //learner detail fetch end
        $('#seatAllotmentModal2').modal('hide');
        $('#seatAllotmentModal3').modal('show');
        $('#update_seat_no').val(seat_no);
        $('#update_user_id').val(user_id);
        $('#update_plan_end_date').val(end_date);
            var seatDisplayMap = @json(
            collect(generateSeatNumbers())->mapWithKeys(function($seat) {
                // If floor info exists, show "floor-seat (floor name)"
                if (!empty($seat['floor']) && !empty($seat['floor_name'])) {
                    return [$seat['main'] => $seat['floor'] . ' (' . $seat['floor_name'] . ')'];
                } else {
                    // Fallback: show main seat number
                    return [$seat['main'] => $seat['main']];
                }
            })
        );
        if(seat_no){
                const seatDisplay = seatDisplayMap[seat_no] ?? seat_no;
                $('#seat_number_upgrades').text(lpT('Renew Seat No.:') + ' '  + seatDisplay);
        }else{
                $('#seat_number_upgrades').text(lpT('Renew Seat No.:') + ' GEN');
        }
        
        fetchPlanTypesRenew(seat_no, user_id,learner_detail_id);
    });

     // RENEW FORM SUBMIT
    $(document).on('submit', '#upgradeForm', function(event) {
       
        event.preventDefault();
        var formData = new FormData(this);
        var learner_id = $('#update_user_id').val();
        var user_id = $('#update_user_id').val();
        var plan_id = $('#plan_id2').val();
        var plan_type_id = $('#plan_type_id_renew').val();
        var plan_price_id = $('#plan_price_id2').val();
        var errors = {};

        if (!plan_id) {
            // errors.plan_id = 'Plan is required.';
            errors.plan_id2 = lpT('Plan is required.');
        }

        if (!plan_type_id) {
            errors.plan_type_id_renew = lpT('Plan Type is required.');
            // errors.plan_type_id = 'Plan Type is required.';
        }

        if (!plan_price_id) {
            errors.plan_price_id2 = lpT('Price is required.');
            // errors.plan_price_id = 'Price is required.';

        }

        var renewPaymentMode = $(this).find('select[name="payment_mode"]').val();
        var renewDueDate = $(this).find('input[name="due_date"]').val();

        // Check if there is a pending amount in Renew modal
        const renewPlanPrice = parseFloat($('#plan_price_id2').val()) || 0;
        const renewPaidAmount = parseFloat($('#new_plan_price2').val()) || 0;
        const renewLockerAmount = parseFloat($('#locker_amount2').val()) || 0;
        const renewDiscountRaw = parseFloat($('#discount_amount3').val()) || 0;
        const renewDiscountType = $('#discount_type').val();
        const renewPrevPending = parseFloat($('#previous_pending').val()) || 0;
        let renewDiscountAmt = 0;
        if (renewDiscountType === 'percentage') {
            renewDiscountAmt = ((renewPlanPrice + renewLockerAmount) * renewDiscountRaw) / 100;
        } else {
            renewDiscountAmt = renewDiscountRaw;
        }
        const renewGross = renewPlanPrice + renewLockerAmount - renewDiscountAmt + renewPrevPending;
        const renewEffectiveTotal = renewGross - renewAdvanceUsed(renewGross);
        const renewHasPending = (renewEffectiveTotal - renewPaidAmount) > 0;

        var $renewDueDateInput = $(this).find('input[name="due_date"]');
        if ($renewDueDateInput.prop('disabled')) {
            formData.delete('due_date');
        } else {
            if (renewPaymentMode === '3' && !renewDueDate) {
                errors.due_date2 = lpT('Due Date is required when Payment Mode is Pay Later.');
            } else if (renewHasPending && !renewDueDate) {
                errors.due_date2 = lpT('Due Date is required when there is a pending amount.');
            }
        }

        if (Object.keys(errors).length > 0) {
            $(".is-invalid").removeClass("is-invalid");
            $(".invalid-feedback:not(.booking-date-error-msg)").remove();
            $("#due_date2_error").text('').hide();

            $.each(errors, function(key, value) {
                var inputField = $("#" + key);
                inputField.addClass("is-invalid");
                if (key === 'due_date2') {
                    $('#due_date2_error').text(value).show();
                } else {
                    inputField.after('<div class="invalid-feedback">' + value + '</div>');
                }
            });
            return; 
        }

        formData.append('_token', '{{ csrf_token() }}');
        var formId='renewSeat';
        var fieldName='plan';
        var newValue=plan_id ;
        var oldValue=$('#hidden_plan').val();


        $.ajax({
            url: '{{ route('learner.upgrade.renew.store') }}', 
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
               
                if (response.status) {
                    Swal.fire({
                        icon: 'success',
                        title: lpT('Success!'),
                        text: lpT('Renew successful'),
                        confirmButtonText: lpT('OK')
                    }).then((result) => {
                        
                        $('#seatAllotmentModal3').modal('hide');
                        $('#seatAllotmentModal3').one('hidden.bs.modal', function () {
                            // Seat map / members list refresh in place (same data as a reload)
                            if (typeof window.lpRefresh === 'function') { window.lpRefresh(); return; }
                            if (result.isConfirmed) {
                                window.location.href = '{{ route('seats') }}';
                                location.reload(true);
                            }

                            window.location.reload();
                        });
                    });

                   
                } else if (response.errors) {
                   
                    showFormErrors(response.errors);
                }  else {
                    
                    $(".error-message").text(response.message).show();
                    $(".success-message").hide();
                    // Swal.fire({
                    //     icon: 'error',
                    //     title: 'Error!',
                    //     text: response.message || 'Something went wrong. Please try again.'
                    //     }).then((result) => {
                        
                    //     $('#seatAllotmentModal3').modal('hide');
                    // });
                }
            },
            error: function(xhr, status, error) {
                            
                if (xhr.status === 422) {
                   
                    const response = xhr.responseJSON;
                    
                    // showFormErrors(response); 
                    if (response.error) {
                        $(".error-message").text(response.message).show();
                        $(".success-message").hide();
                    }                      
                } else {
                   if (xhr.status === 409) {
                  
                        Swal.fire({
                            icon: 'warning',
                            title: lpT('Renewal Blocked'),
                            text: lpT(xhr.responseJSON.message)
                            }).then((result) => {
                        
                                $('#seatAllotmentModal3').modal('hide');
                      
                            });
                    } else {
                   
                        Swal.fire({
                            icon: 'error',
                            title: lpT('Error!'),
                            text: lpT('Something went wrong. Please try again.')
                            }).then((result) => {
                        
                                $('#seatAllotmentModal3').modal('hide');
                            });
                    }
                }
        }

        });
    });



    


    $(document).ready(function() {
        

         
      

        let table = new DataTable('#datatable');
        //learner edit page 
        var edit_seat_id=$("#edit_seat").val();
        if(edit_seat_id){
            getTypeSeatwise(edit_seat_id);
            $('#plan_type_id').trigger('change');
        }

          // Get Plan Type at All Forms wherever is needed
        function fetchPlanTypes(seat_no, user_id,learner_detail_id) {
           
            if ((seat_no && user_id) || learner_detail_id) {
                $.ajax({
                    url: '{{ route('gettypePlanwise') }}',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    },
                    type: 'GET',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "seat_no": seat_no,
                        "user_id": user_id,
                        "learner_detail_id": learner_detail_id,
                    },
                    dataType: 'json',
                    success: function (html) {
                        console.log("renew",html);
                        $("#plan_type_id2").empty(); 
                        $("#plan_id2").empty(); 

                        if (html[0]) {
                            $.each(html[0], function (key, value) {
                                $("#plan_type_id2").append('<option value="' + key + '">' + value + '</option>');
                            });
                        } else {
                            $("#plan_type_id2").append('<option value="">' + lpT('Choose') + '</option>');
                        }
                       

                        if (html[1]) {
                             $.each(html[1], function (key, value) {
                                $("#plan_id2").append('<option value="' + key + '">' + value + '</option>');
                            });
                        }

                        if (html[2]){
                           $("#plan_price_id2").val(html[2].plan_price_id);      
                        }

                        if(html[3]){
                            $("#locker_amount2").val(html[3].locker_amount);  
                            $("#discount_amount3").val(html[3].discount_amount);  
                            $("#new_plan_price").val(html[3].discount_amount);  

                            if (html[3].locker_amount && parseFloat(html[3].locker_amount) > 0) {
                                $("#locker").val('yes');
                                $("#locker_amount2").val(html[3].locker_amount);
                            } else {
                                $("#locker").val('no');
                                $("#locker_amount2").val('');
                            }

                            if (html[3].discount_amount && parseFloat(html[3].discount_amount) > 0) {
                                $("#discount_type").val('amount');
                                $("#discount_amount3").val(html[3].discount_amount);
                            } else {
                                $("#discount_type").val('');
                                $("#discount_amount3").val('');
                            }
                        }
                        
                        popupautoCalculatePaidAmount(); 
                    },
                    error: function (xhr, status, error) {
                        console.error("AJAX error:", status, error); // Log any errors
                    }
                });
            } else {
                $("#plan_type_id2").empty();
                $("#plan_type_id2").append('<option value="">' + lpT('Choose Shift') + '</option>');
            }
        }

       

       

          // Get Plan Price at All Forms wherever is needed
        function getPlanPrice2(plan_type_id,plan_id){
          
            if (plan_type_id && plan_id) {
                    $.ajax({
                        url: '{{ route('getPricePlanwise') }}',
                        type: 'GET',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "plan_type_id": plan_type_id,
                            "plan_id": plan_id,
                        },
                        dataType: 'json',
                        success: function(html) {
                           if (html !== undefined && html !== null && html !== '') {
                                $('#pending_amt3').html('');
                                if ($("#plan_price").length) {
                                   
                                    $("#plan_price").val(html);
                                    autoCalculatePaidAmount2();
                                    $("#error-message").hide();
                                }
                                $("#error-message").hide();
                            } else {
                                
                                 $("#plan_price").val("");
                                $("#pending_amt").html(lpT("No Plan Price Added Yet."));
                                $("#paid_amount").val("");
                            }
                        }

                    });
            } else {
               
                $("#plan_price").empty();
                $("#paid_amount").empty();
            
            }
        }

           // Get Plan Price at Renew popup Forms wherever is needed
        function getPlanPriceRenew(plan_type_id,plan_id){
          
            if (plan_type_id && plan_id) {
                    $.ajax({
                        url: '{{ route('getPricePlanwise') }}',
                        type: 'GET',
                        data: {
                            "_token": "{{ csrf_token() }}",
                            "plan_type_id": plan_type_id,
                            "plan_id": plan_id,
                            "learner_id": carryParams($('#upgradeForm')).learner_id,
                            "drop_slot_ids": carryParams($('#upgradeForm')).drop_slot_ids,
                        },
                        dataType: 'json',
                        success: function(html) {
                            if (html !== undefined && html !== null && html !== '') {

                                if ($("#plan_price_id2").length) {
                                   
                                    $("#plan_price_id2").val(html);
                                    autoCalculatePaidAmount2();
                                    $("#error-message").hide();
                                }
                                $("#error-message").hide();
                            } else {
                                
                                 $("#plan_price_id2").val("");
                                $("#pending_amt").html(lpT("No Plan Price Added Yet."));
                                $("#paid_amount").val("");
                            }
                        }

                    });
            } else {
               
                $("#plan_price").empty();
                $("#paid_amount").empty();
            
            }
        }

        // Auto calculate paid amount when plan price, locker or discount changes
        $('#plan_price_id, #locker_amount').on('change', autoCalculatePaidAmount);
        $('#plan_price_id, #locker_amount_book').on('change', autoCalculatePaidAmount);
   
          // If Discount amt is enter it can change the paid amt on RE-NEW Popup
        $('#discount_type').on('change', function (){
            const type = $(this).val();
            if (type === 'percentage') {
                $('#typeVal').text('%');
            } else if (type === 'amount') {
                $('#typeVal').text('INR');
            } else {
                $('#typeVal').text('INR / %');
            }
          popupautoCalculatePaidAmount();
        });
          // If Discount amt is enter it can change the paid amt on RE-NEW FORM
        $('#discount_amount2').on('input', function () {
            autoCalculatePaidAmount2(); // Recalculate if amount changes
        });
        $('#discountType2').on('change', function (){
           const type = $(this).val();
            if (type === 'percentage') {
                $('#typeVal3').text('%');
            } else if (type === 'amount') {
                $('#typeVal3').text('INR');
            } else {
                $('#typeVal3').text('INR / %');
            }
            autoCalculatePaidAmount2(); 
          
        });
        

         // If user manually updates paid_amount in RENEW, update pending as well
        $('#new_plan_price2').on('input', calculatePendingAmountRenew);

        // Unlock the due date the moment Pay Later is picked, even if there's no pending amount.
        $(document).on('change', '#upgradeForm select[name="payment_mode"]', calculatePendingAmountRenew);

        // If user manually updates paid_amount in RENEW upgrade, update pending as well
        $('#new_plan_price').on('input', calculatePendingAmountRenewUpgrade);
         // If user manually updates paid_amount in RENEW upgrade, update pending as well
        $('#diffrence_amount').on('input', calculatePendingAmountChangePlan);

       
        
         // Manage Locaker in Other Form
        $('#toggleFieldCheckbox, #plan_id').on('change', function () {
           
            var needLocker = $('#toggleFieldCheckbox').val();
            var planId     = $('#plan_id').val();
            const locker_user_id     = $('#user_id').val();
           
            if (needLocker === 'yes') {
                
                $('#locker_no2').removeAttr('readonly');
                $('#locker_no3').removeAttr('readonly');
                $('#locker_no').removeAttr('readonly');
                $.get("{{ route('locker.price') }}", { plan_id: planId })
                .done(function(json) {
                    $('#locker_amount').val(json.price);
                    // ✅ call here AFTER value is set
                    autoCalculatePaidAmount2(); 
                })
                .fail(function() {
                    $('#locker_amount').val('').prop('readonly', true);
                    autoCalculatePaidAmount2(); 
                });

                
                //locker no get
                getLockerNo(locker_user_id,'locker_no3');
            } else {
                $('#locker_amount').attr('readonly', true);
                $('#locker_no').attr('readonly', true);
                $('#locker_no2').attr('readonly', true);
                $('#locker_no3').attr('readonly', true);
                $('#locker_amount').val(0);
                $('#locker_no').val('');
                $('#locker_no2').val('');
                $('#locker_no3').val('');
                // ✅ call here when locker is disabled
                autoCalculatePaidAmount2(); 
            }
        });

      

       
    
     

       
        
       
        
        $('#plan_type_id2').on('change', function(event) {
            var plan_type_id = $(this).val();
            var plan_id = $('#plan_id2').val() || $('#plan_id').val() || $('#plan_id3').val() || $('#plan_id4').val() || $('#change_plan_plan_id').val();
            
            if (plan_type_id && plan_id) {
                getPlanPrice2(plan_type_id, plan_id);
            } else {
                $("#plan_price").val('');
            }
        });

        $('#plan_type_id_renew').on('change', function(event) {
            var plan_type_id = $(this).val();
            var plan_id2 = $('#plan_id2').val();
            if (plan_type_id && plan_id2) {
                getPlanPriceRenew(plan_type_id, plan_id2);
            } else {
                $("#plan_price").val('');
            }
        });

        // Onchange of Plan get Plan Price and use at each form wherever is needed 
        $('#plan_id,#plan_id2,#plan_id3').on('change', function(event) {
            event.preventDefault();
            var plan_id = $(this).val();
            var plan_type_id = $('#plan_type_id').val();
            var plan_type_id2 = $('#plan_type_id2').val();
            var plan_start_date = $('#plan_start_date').val();
          
            if (plan_type_id && plan_id) {
                getPlanPrice(plan_type_id, plan_id);
            } else if (plan_type_id2 && plan_id) {
                getPlanPrice(plan_type_id2, plan_id);
            }

            if (plan_start_date && plan_id) {
                addChargeableDays(plan_id, plan_start_date);
            }
        });


        // Get Price form Plan Type and Plan in All Form Wherever is needed
        $('#update_plan_id, #updated_plan_type_id').on('change', function (event) {
            event.preventDefault();
            var update_plan_type_id = $('#updated_plan_type_id').val();
            var update_plan_id =$('#update_plan_id').val();
       
            if (update_plan_id && update_plan_type_id) {
                $.ajax({
                    url: '{{ route('getPricePlanwiseUpgrade') }}',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    },
                    type: 'GET',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "update_plan_type_id": update_plan_type_id,
                        "update_plan_id": update_plan_id,
                    },
                    dataType: 'json',
                    success: function(html) {
                       
                        $.each(html, function(key, value) {
                            $("#updated_plan_price_id").val(value);
                        });
                    }
                });
            } else {
                $("#updated_plan_price_id").empty();
                $("#updated_plan_price_id").append('<option value="">' + lpT('Select Plan Price') + '</option>');
            }
        });


       

      
       

      


        

       
       

        
        // Get Transaction Information show at View Details Page
        $('#transaction_id').on('change', function(event) {
          event.preventDefault();
          var transaction_id = $(this).val();
         
          if (transaction_id) {
              $.ajax({
                  url: '{{ route('getTransactionDetail') }}',
                  headers: {
                      'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                  },
                  type: 'GET',
                  data: {
                      "_token": "{{ csrf_token() }}",
                      "transaction_id": transaction_id,
                     
                  },
                  dataType: 'json',
                  success: function(response) {
                if (response.error) {
                    alert(response.error);
                } else {
                        $('#plan_name').val(response.plan.name);
                        $('#plan_type_name').val(response.plantype.name);
                        $('#plan_price').val(response.plan_price_id );
                        $('#plan_start_date ').val(response.plan_start_date );
                        $('#plan_end_date ').val(response.plan_end_date );
                    }
                },
                error: function(xhr) {
                    alert(lpT('Error fetching transaction details.'));
                }
              });
          }
        });


        // Manage Locker Function on RE-NEW FORM
        $('#locker').on('change', function () {
            var needLocker = $(this).val();
            var planId     = $('#plan_id2').val();
            var locker_user_id     = $('#update_user_id').val();
            if (needLocker === 'yes') {
                $('#locker_no2').removeAttr('readonly');
             
              
                $.get("{{ route('locker.price') }}", { plan_id: planId })
                .done(function(json) {
                    $('#locker_amount2').val(json.price);
                     
                    popupautoCalculatePaidAmount(); 
                    
                })
                .fail(function() {
                    $('#locker_amount2').val('').prop('readonly', true);
                    popupautoCalculatePaidAmount(); 
                });

                //locker no get
                getLockerNo(locker_user_id,'locker_no2');
            } else {
                $('#locker_amount2').attr('readonly', true);
                $('#locker_amount2').val('');
                $('#locker_no2').val('');
                popupautoCalculatePaidAmount(); 
            }
        });

        function getLockerNo(learner_id, addid) {
            // locker no. get
            $.get("{{ route('locker.no') }}", { learner_id: learner_id })
            .done(function (json) {
                if (window.lbLockerEnsure) window.lbLockerEnsure('#' + addid, json.learner.locker_no); // locker dropdown: add the learner's own
                $('#' + addid).val(json.learner.locker_no); // if you're passing an element ID
                // or use $('.' + addid) if you're passing a class name
            })
            .fail(function () {
                $('#' + addid).val('').prop('readonly', true);
            });
        }

      


        // If Discount amt is enter it can change the paid amt on RE-NEW FORM
        $('#discount_amount3').on('input', function () {
            popupautoCalculatePaidAmount();
        });

        // View Booked Seat Details on Seat Assignment Page
        $(document).on('click', '.second_popup_without_seat', function() {
            $('#upgrade, #modalBtnRenew, #modalBtnUpgradePlan, #modalBtnChangePlan, #modalBtnEditPlan, #headerEditPlanBtn, #modalBtnSettlement, #modalBtnReactive').hide();
            $('#modalOpContainer').html('<div class="py-2 text-center text-muted small w-100" id="modalOpLoadingPlaceholder"><i class="fa-solid fa-spinner fa-spin me-1"></i> ' + lpT('Loading actions...') + '</div>');
            $('#subscriptionDisplay, #planDurationDisplay, #planPriceModeDisplay, #planTiming').html('<i class="fa-solid fa-spinner fa-spin text-muted" style="font-size: 0.72rem;"></i>');
            var userId = $(this).data('userid');
            $('#user_id').val(userId);
            $('#seatAllotmentModal2').modal('show');
           
            if (userId) {
                $.ajax({
                    url: '{{ route('learners.show')}}',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                    },
                    type: 'GET',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "id": userId,
                    },
                    dataType: 'json',
                    success: function(html) {
                        $('#learner_detail_id').val(html.learner_detail_id);
                        $('#owner').text(html.name);
                        $('#learner_dob').text(html.dob);
                        $('#learner_email').text(html.email);
                        $('#learner_mobile').text(html.mobile);

                        // Populate combined fields and base elements
                        populateSeatModalInfo(html);
                       
                        if(html.seat_no){
                             $('#seat_details_info').html(
                                lpT('Booking Details of Seat No. :') + ' ' +
                                html.seat_no + 
                                ' <span class="badge rounded-pill bg-danger">' + html.overdue + '</span> ' +
                                '<span class="badge rounded-pill" style="background-color: #18225f; color: #ffffff;">' + html.pending + '</span>'
                            );
                        }else{
                            $('#seat_details_info').text(lpT('Booking Details of Seat No. :') + ' ' + lpT('General'));
                        }

                        $('#extendday').html(html.seat_status);

                        // Apply Seat Map Action Menu Conditional Rules
                        if (typeof window.setupSeatMapModalActionRules === 'function') {
                            window.setupSeatMapModalActionRules(html);
                        } else if (typeof setupSeatMapModalActionRules === 'function') {
                            setupSeatMapModalActionRules(html);
                        }
                    }
                });
            }

        });

        // Explicit click handlers for Seat Map View Details Modal action items
        $(document).on('click', '#modalBtnEditProfile, #headerEditProfileBtn', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.edit", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnEditPlan, #headerEditPlanBtn', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.edit.plan", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnChangePlan', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learner.change.plan", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnUpgradePlan', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.upgrade", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnSwap', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.swap", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnTransactions', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.transactions", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnProfile', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("learners.show", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnHistory', function(e) {
            e.preventDefault();
            var learnerId = $('#user_id').val();
            if (learnerId) {
                window.location.href = '{{ route("seats.history.show", ":id") }}'.replace(':id', learnerId);
            }
        });

        $(document).on('click', '#modalBtnMiscPayment', function(e) {
            e.preventDefault();
            var learnerDetailId = $('#learner_detail_id').val();
            if (learnerDetailId) {
                window.location.href = '{{ route("learner.other.payment", ":id") }}'.replace(':id', learnerDetailId);
            }
        });

        $(document).on('click', '#modalBtnIdCard', function(e) {
            e.preventDefault();
            var learnerDetailId = $('#learner_detail_id').val();
            if (learnerDetailId) {
                window.open('{{ route("idCard", ":id") }}'.replace(':id', learnerDetailId), '_blank');
            }
        });

        $(document).on('click', '#modalBtnReceipt', function(e) {
            e.preventDefault();
            var learnerDetailId = $('#learner_detail_id').val();
            if (learnerDetailId) {
                window.open('{{ route("idCard", ":id") }}'.replace(':id', learnerDetailId), '_blank');
            }
        });

        $(document).on('click', '#modalBtnWhatsapp', function(e) {
            e.preventDefault();
            var mobile = $('#learner_mobile').text().trim();
            if (mobile) {
                var cleanMobile = mobile.replace(/\D/g, '');
                window.open('https://wa.me/91' + cleanMobile, '_blank');
            }
        });

        // Left & Right Scroll Arrow Click Handlers for Seat Map Action Slider
        $(document).on('click', '#opScrollLeftBtn', function(e) {
            e.preventDefault();
            var $container = $('#modalOpContainer');
            $container.animate({ scrollLeft: $container.scrollLeft() - 220 }, 250);
        });

        $(document).on('click', '#opScrollRightBtn', function(e) {
            e.preventDefault();
            var $container = $('#modalOpContainer');
            $container.animate({ scrollLeft: $container.scrollLeft() + 220 }, 250);
        });

        // Helper: Combine Subscription, Plan Duration, and Plan Price & Mode for Seat Details Modal
        function updateSeatModalCombinedFields(html, paymentmode, startDateStr, endDateStr) {
            // 1. Subscription (Plan Type + Plan Name matching Learner List)
            var subText = '—';
            if (html.plan_type_name && html.plan_name) {
                subText = html.plan_type_name + ' (' + html.plan_name + ')';
            } else if (html.plan_type_name) {
                subText = html.plan_type_name;
            } else if (html.plan_name) {
                subText = html.plan_name;
            }
            $('#subscriptionDisplay').text(subText);

            // 2. Plan Duration (Start Date to End Date)
            var formatSafe = function(d) {
                if (!d || d === 'NA' || d === '—') return '';
                if (typeof formatDate === 'function') {
                    var parsed = formatDate(d);
                    if (parsed && parsed !== 'Invalid Date') return parsed;
                }
                return d;
            };
            var sDate = formatSafe(startDateStr || html.plan_start_date);
            var eDate = formatSafe(endDateStr || html.plan_end_date);
            var durationText = '—';
            if (sDate && eDate) {
                durationText = lpT(':from to :to', {from: sDate, to: eDate});
            } else if (sDate) {
                durationText = lpT('From :date', {date: sDate});
            } else if (eDate) {
                durationText = lpT('Until :date', {date: eDate});
            }
            $('#planDurationDisplay').text(durationText);

            // 3. Plan Price & Mode (e.g. ₹1000 (Online))
            var priceVal = (html.plan_price_id !== undefined && html.plan_price_id !== null && html.plan_price_id !== '') ? '₹' + html.plan_price_id : '';
            var modeVal = paymentmode || '';
            var priceModeText = '—';
            if (priceVal && modeVal) {
                priceModeText = priceVal + ' (' + modeVal + ')';
            } else if (priceVal) {
                priceModeText = priceVal;
            } else if (modeVal) {
                priceModeText = modeVal;
            }
            $('#planPriceModeDisplay').text(priceModeText);
        }

        // Helper: Robust Date Parser for YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY, ISO, etc.
        function parseSeatModalSafeDate(dateStr) {
            if (!dateStr) return null;
            if (typeof dateStr !== 'string') dateStr = String(dateStr);
            dateStr = dateStr.trim();
            if (!dateStr || dateStr === 'NA') return null;

            // Check DD-MM-YYYY or DD/MM/YYYY
            var dmyMatch = dateStr.match(/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/);
            if (dmyMatch) {
                var day = parseInt(dmyMatch[1], 10);
                var month = parseInt(dmyMatch[2], 10) - 1;
                var year = parseInt(dmyMatch[3], 10);
                var d = new Date(year, month, day);
                d.setHours(0, 0, 0, 0);
                return isNaN(d.getTime()) ? null : d;
            }

            // Check YYYY-MM-DD or YYYY/MM/DD
            var ymdMatch = dateStr.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/);
            if (ymdMatch) {
                var year = parseInt(ymdMatch[1], 10);
                var month = parseInt(ymdMatch[2], 10) - 1;
                var day = parseInt(ymdMatch[3], 10);
                var d = new Date(year, month, day);
                d.setHours(0, 0, 0, 0);
                return isNaN(d.getTime()) ? null : d;
            }

            var parsed = new Date(dateStr);
            if (!isNaN(parsed.getTime())) {
                parsed.setHours(0, 0, 0, 0);
                return parsed;
            }
            return null;
        }

        // Helper function for Seat Map Action Menu Conditional Rules & Route Data Assignment
        function setupSeatMapModalActionRules(html) {
            var learnerId = html.learner_id || html.id || $('#user_id').val();
            var learnerDetailId = html.learner_detail_id || $('#learner_detail_id').val();

            // When server returns actions_html matching exact learner list conditions
            if (html.actions_html) {
                $('#modalOpContainer').html(html.actions_html);
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    var tooltipTriggerList = [].slice.call(document.querySelectorAll('#modalOpContainer [data-bs-toggle="tooltip"]'));
                    tooltipTriggerList.map(function (tooltipTriggerEl) {
                        return new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                }
                if (html.can_renew_membership) {
                    $('#upgrade').show();
                } else {
                    $('#upgrade').hide();
                }
                if (learnerId) {
                    $('#headerEditProfileBtn').attr('href', '{{ route("learners.edit", ":id") }}'.replace(':id', learnerId));
                }
                if (parseInt(html.frozen_status || 0) === 1) {
                    $('#headerEditProfileBtn').hide();
                } else {
                    $('#headerEditProfileBtn').show();
                }
                return;
            }

            // Populate links & attributes for modal action items
            if (learnerId) {
                var editUrl = '{{ route("learners.edit", ":id") }}'.replace(':id', learnerId);
                var changePlanUrl = '{{ route("learner.change.plan", ":id") }}'.replace(':id', learnerId);
                var upgradePlanUrl = '{{ route("learners.upgrade", ":id") }}'.replace(':id', learnerId);
                var swapUrl = '{{ route("learners.swap", ":id") }}'.replace(':id', learnerId);
                var transactionsUrl = '{{ route("learners.transactions", ":id") }}'.replace(':id', learnerId);
                var profileUrl = '{{ route("learners.show", ":id") }}'.replace(':id', learnerId);
                var expireUrl = '{{ route("learner.expire", ":id") }}'.replace(':id', learnerId);
                var activityUrl = '{{ route("activities.all") }}' + '?learner_id=' + learnerId;
                var historyUrl = '{{ route("seats.history.show", ":id") }}'.replace(':id', html.seat_id || learnerId);

                $('#modalBtnEditProfile, #headerEditProfileBtn').attr('href', editUrl);
                $('#modalBtnEditPlan, #headerEditPlanBtn').attr('href', '{{ route("learners.edit.plan", ":id") }}'.replace(':id', learnerId));
                $('#modalBtnChangePlan').attr('href', changePlanUrl);
                $('#modalBtnUpgradePlan').attr('href', upgradePlanUrl);
                $('#modalBtnSwap').attr('href', swapUrl);
                $('#modalBtnTransactions').attr('href', transactionsUrl);
                $('#modalBtnProfile').attr('href', profileUrl);
                $('#modalBtnExpire').attr('href', expireUrl);
                $('#modalBtnActivity').attr('href', activityUrl);
                $('#modalBtnHistory').attr('href', historyUrl);
            }

            if (learnerDetailId) {
                var miscPaymentUrl = '{{ route("learner.other.payment", ":id") }}'.replace(':id', learnerDetailId);
                var idCardUrl = '{{ route("idCard", ":id") }}'.replace(':id', learnerDetailId);
                var receiptUrl = '{{ route("idCard", ":id") }}'.replace(':id', learnerDetailId);

                $('#modalBtnMiscPayment').attr('href', miscPaymentUrl);
                $('#modalBtnIdCard').attr('href', idCardUrl);
                $('#modalBtnReceipt').attr('href', receiptUrl);
            }

            // WhatsApp link
            if (html.mobile) {
                var cleanMobile = String(html.mobile).replace(/\D/g, '');
                $('#modalBtnWhatsapp').attr('href', 'https://wa.me/91' + cleanMobile);
            } else {
                $('#modalBtnWhatsapp').attr('href', 'javascript:void(0)');
            }

            // Gift button data attributes
            $('#modalBtnGift')
                .attr('data-learner_id', learnerId)
                .data('learner_id', learnerId);

            // Freeze button data attributes & label toggle
            var isFrozen = parseInt(html.frozen_status || 0) === 1;
            $('#modalBtnFreeze')
                .attr('data-learner_id', learnerId)
                .data('learner_id', learnerId)
                .attr('data-learnerdetail', learnerDetailId)
                .data('learnerdetail', learnerDetailId)
                .attr('data-status', isFrozen ? 1 : 0)
                .data('status', isFrozen ? 1 : 0);

            if (isFrozen) {
                $('#modalBtnFreeze .op-icon-label').text(lpT('Unfreeze'));
                $('#modalBtnFreeze .op-icon-circle').html('<i class="fa-solid fa-pause"></i>');
                $('#modalBtnFreeze').attr('title', lpT('Unfreeze Plan'));
            } else {
                $('#modalBtnFreeze .op-icon-label').text(lpT('Freeze'));
                $('#modalBtnFreeze .op-icon-circle').html('<i class="fa-solid fa-snowflake"></i>');
                $('#modalBtnFreeze').attr('title', lpT('Freeze Plan'));
            }

            // Settlement button data attributes
            $('#modalBtnSettlement')
                .attr('data-id', learnerId)
                .data('id', learnerId)
                .attr('data-learnerdetail', learnerDetailId)
                .data('learnerdetail', learnerDetailId);

            // Delete button data attributes
            $('#modalBtnDelete')
                .attr('data-id', learnerId)
                .data('id', learnerId)
                .attr('data-learnerdetail', learnerDetailId)
                .data('learnerdetail', learnerDetailId)
                .attr('data-seat', html.seat_no || '')
                .data('seat', html.seat_no || '')
                .attr('data-payblerefund', 0)
                .data('payblerefund', 0);

            // Close seat data attributes
            $('#modalBtnCloseSeat')
                .attr('data-id', learnerId)
                .data('id', learnerId)
                .attr('data-learnerdetail', learnerDetailId)
                .data('learnerdetail', learnerDetailId)
                .attr('data-learner_detail_id', learnerDetailId)
                .data('learner_detail_id', learnerDetailId)
                .attr('data-plan_end_date', html.plan_end_date || '')
                .data('plan_end_date', html.plan_end_date || '')
                .attr('data-payblerefund', 0)
                .data('payblerefund', 0);

            // Bind Renew button click on modal icon
            $('#modalBtnRenew').off('click').on('click', function(e) {
                e.preventDefault();
                $('#upgrade').trigger('click');
            });

            // Days & status calculations
            var daysRemaining = (html.diff_in_days !== undefined && html.diff_in_days !== null) ? parseInt(html.diff_in_days) : 999;
            var extendDaysRemaining = (html.diff_extend_day !== undefined && html.diff_extend_day !== null) ? parseInt(html.diff_extend_day) : 999;

            var todayDate = new Date();
            todayDate.setHours(0, 0, 0, 0);

            if (isNaN(daysRemaining) || daysRemaining === 999) {
                var parsedEndDate = parseSeatModalSafeDate(html.plan_end_date);
                if (parsedEndDate) {
                    daysRemaining = Math.ceil((parsedEndDate - todayDate) / (1000 * 3600 * 24));
                    if (isNaN(extendDaysRemaining) || extendDaysRemaining === 999) {
                        extendDaysRemaining = daysRemaining;
                    }
                }
            }

            // Calculate exact days since booking/start (using minimum non-negative difference)
            var diffList = [];

            if (html.created_at) {
                var cDate = parseSeatModalSafeDate(html.created_at);
                if (cDate) {
                    var d1 = Math.floor((todayDate - cDate) / (1000 * 3600 * 24));
                    if (d1 >= 0) diffList.push(d1);
                }
            }

            if (html.join_date) {
                var jDate = parseSeatModalSafeDate(html.join_date);
                if (jDate) {
                    var d2 = Math.floor((todayDate - jDate) / (1000 * 3600 * 24));
                    if (d2 >= 0) diffList.push(d2);
                }
            }

            if (html.plan_start_date) {
                var pDate = parseSeatModalSafeDate(html.plan_start_date);
                if (pDate) {
                    var d3 = Math.floor((todayDate - pDate) / (1000 * 3600 * 24));
                    if (d3 >= 0) diffList.push(d3);
                }
            }

            if (html.days_since_start !== undefined && html.days_since_start !== null) {
                var backendDiff = parseInt(html.days_since_start);
                if (!isNaN(backendDiff) && backendDiff >= 0) diffList.push(backendDiff);
            }

            var daysSinceStart = diffList.length > 0 ? Math.min.apply(null, diffList) : 0;

            // Change Plan / Edit Plan windows of the branch (Branches tiles; same rule as planStartWindowOpen():
            // open while days from the plan start < the branch days, always before the plan starts, 0 = off)
            var daysFromPlanStart = daysSinceStart;
            if (html.plan_start_date) {
                var psDate = parseSeatModalSafeDate(html.plan_start_date);
                if (psDate) daysFromPlanStart = Math.floor((todayDate - psDate) / (1000 * 3600 * 24));
            }
            var changePlanDays = parseInt(html.change_plan_days, 10); if (isNaN(changePlanDays)) changePlanDays = 7;
            var editPlanDays = parseInt(html.edit_plan_days, 10); if (isNaN(editPlanDays)) editPlanDays = 3;
            var changePlanOpen = changePlanDays > 0 && daysFromPlanStart < changePlanDays;
            var editPlanOpen = editPlanDays > 0 && daysFromPlanStart < editPlanDays;

            var pendingAmount = parseFloat(html.pending_amount_num !== undefined ? html.pending_amount_num : (html.pending || 0)) || 0;
            var isLearnerActive = parseInt(html.status !== undefined ? html.status : 1) !== 0;

            // --- STRICT LEARNER LIST & REQUESTED CONDITIONAL RULES ---

            // 1. Edit Profile: Shown when not frozen
            if (!isFrozen) {
                $('#modalBtnEditProfile').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnEditProfile').hide();
            }

            // 2. Edit Plan: inside the branch's Edit Plan window (edit_plan_days from the plan start) & not frozen
            if (editPlanOpen && !isFrozen) {
                $('#modalBtnEditPlan, #headerEditPlanBtn').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnEditPlan, #headerEditPlanBtn').hide();
            }

            // 3. Swap Seat: Shown when not frozen
            if (!isFrozen) {
                $('#modalBtnSwap').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnSwap').hide();
            }

            // 4. Change Plan: inside the branch's Change Plan window (change_plan_days from the plan start) & not frozen
            if (changePlanOpen && !isFrozen) {
                $('#modalBtnChangePlan').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnChangePlan').hide();
            }

            // renewal window of the learner's branch (renewWindowDays(), sent with the learner data)
            var renewWindow = parseInt(html.renew_window_days, 10);
            if (isNaN(renewWindow)) renewWindow = 5;
            // 5. Upgrade Plan: icon from the renewal window before the seat expires & not frozen
            if (daysRemaining <= renewWindow && !isFrozen) {
                $('#modalBtnUpgradePlan').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnUpgradePlan').hide();
            }

            // 6. Close Seat / Close Plan: Shown when not frozen
            if (!isFrozen) {
                $('#modalBtnCloseSeat').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnCloseSeat').hide();
            }

            // 7. Reactivate: Shown ONLY if learner is inactive (status == 0) and not frozen
            if (!isLearnerActive && !isFrozen) {
                $('#modalBtnReactive').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnReactive').hide();
            }

            // 8. Miscellaneous Payment, Transactions, ID Card, Profile, Expire, Activity, History, Receipt, WhatsApp: Always shown
            $('#modalBtnMiscPayment, #modalBtnTransactions, #modalBtnIdCard, #modalBtnProfile, #modalBtnExpire, #modalBtnActivity, #modalBtnHistory, #modalBtnReceipt, #modalBtnWhatsapp')
                .css('display', 'inline-flex').show();

            // 9. Gift Days: shown when not frozen and the plan (with its grace days) isn't over
            if (!isFrozen && extendDaysRemaining >= 0) {
                $('#modalBtnGift').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnGift').hide();
            }

            // 10. Freeze Days: Shown if frozen OR active plan (diff_in_days >= 0)
            if (isFrozen || daysRemaining >= 0) {
                $('#modalBtnFreeze').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnFreeze').hide();
            }

            // 11. Settlement: Shown if pending amount > 0
            if (pendingAmount > 0) {
                $('#modalBtnSettlement').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnSettlement').hide();
            }

            // 12. Delete Learner: Always shown for seat map action
            if (learnerId) {
                $('#modalBtnDelete').css('display', 'inline-flex').show();
            } else {
                $('#modalBtnDelete').hide();
            }

            // 13. Renew Button: shown from the renewal window before expiration until extension
            if (daysRemaining <= renewWindow && !isFrozen && parseInt(html.is_renew || 0) == 0 && isLearnerActive) {
                $('#modalBtnRenew').css('display', 'inline-flex').show();
                $('#upgrade').show();
            } else {
                $('#modalBtnRenew').hide();
                $('#upgrade').hide();
            }
        }

        // Close View Detail Modal when any action triggering sweetalert/sub-modal is clicked inside modal action strip
        $('#seatAllotmentModal2').on('click', '#modalOpContainer .settlement-learner, #modalOpContainer .giftDaysBtn, #modalOpContainer .freezDaysBtn, #modalOpContainer .delete-customer, #modalOpContainer .link-close-plan, #modalOpContainer .renew_extend, #modalOpContainer .open-reminder-chooser, #modalOpContainer .open-waba, #modalOpContainer .open-text, #modalOpContainer .open-reminder-chooser-free', function() {
            $('#seatAllotmentModal2').modal('hide');
        });

        window.parseSeatModalSafeDate = parseSeatModalSafeDate;
        window.setupSeatMapModalActionRules = setupSeatMapModalActionRules;
      
    });
        

</script>


<script>
    // Function to handle changes Activity and show that on Dashboard Page
    function handleFormChanges(formId, learnerId) {
        const form = document.getElementById(formId);
        if (!form) {
            console.error('Form not found:', formId);
            return;
        }
        const changes = {}; 
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.dataset.initialValue = input.value;
            input.addEventListener('change', function() {
                const fieldName = this.name;
                const oldValue = this.dataset.initialValue;
                const newValue = this.value;
                // console.log(`Field changed: ${fieldName}, Old Value: ${oldValue}, New Value: ${newValue}`);
                if (oldValue !== newValue) {
                    changes[fieldName] = { oldValue, newValue };
                    this.dataset.initialValue = newValue; 
                }
            });
        });

        // Add submit event listener to the form
        form.addEventListener('submit', function(event) {
            const paymentMode10 = form.querySelector('#payment_mode10');
            const pendingAmount10 = form.querySelector('#pending_amt10');
            if (paymentMode10 && pendingAmount10 && paymentMode10.value === '3') {
                pendingAmount10.value = '';
            }

            for (const fieldName in changes) {
                const { oldValue, newValue } = changes[fieldName];

                const skipClientLogging = [
                    'swapseat', 'renewSeat', 'learnerUpgrade', 'changePlan', 'reactive',
                    'editPlanForm', 'edit', 'deleteSeat', 'closeSeat', 'restoreSeat',
                    'other-payment_page', 'pendingPayment', 'payment_page'
                ];

                if (skipClientLogging.includes(formId) || (typeof formId === 'string' && formId.toLowerCase().includes('payment'))) {
                    // LearnerOperationService, LearnerSeatSwapService & LearnerLifecycleService
                    // already log operations server-side inside DB transactions with exact snapshots.
                    // Payments are tracked in transactions, not learner_operations_log.
                    // Skipping client-side logging prevents duplicate and race-condition log entries.
                } else {
                    // For other operations, log changes for all fields
                    logFieldChange(learnerId, formId, fieldName, oldValue, newValue);
                }
            }
        });
    }

    // Function to log the field changes
    function logFieldChange(learnerId, formId, fieldName, oldValue, newValue) {
       
        console.log('Logging change for learner:', learnerId, formId, fieldName, oldValue, newValue);
        fetch("{{ route('learner.log') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
            },
            body: JSON.stringify({
                learner_id: learnerId,
                field_updated: fieldName,
                old_value: oldValue,
                new_value: newValue,
                operation: formId,
                updated_by: {{ getAuthenticatedUser()->id }},
                created_at: new Date().toISOString(),
            }),
        })
        .then(response => response.json())
        .then(data => console.log('Change logged successfully:', data))
        .catch(error => console.error('Error logging change:', error));
    }

    // Increase Message Send Count and store it in DB to show on Dashboard Counts
    function incrementMessageCount(id, type) {
        fetch(`increment-message-count`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                id: id,
                type: type
            })
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                console.log(`${type} message count updated for user ID: ${id}`);
            } else {
                console.error('Failed to update message count');
            }
        })
        .catch(error => console.error('Error:', error));
    }


    

     // auto calculate amount and used at multiple places
    function autoCalculatePaidAmount2() {
        var planPrice = parseFloat($('#plan_price').val()) || 0;
        var lockerAmount = parseFloat($('#locker_amount').val()) || 0;
        var discountType = $('#discountType2').val();
        var discountAmt = parseFloat($('#discount_amount2').val()) || 0;
        var totalAmount = parseFloat($('#total_amount2').val()) || 0;

        if (discountType === 'percentage' ) {
            discountAmount = ((planPrice + lockerAmount) * discountAmt) / 100;
        } else {
            discountAmount = discountAmt;
        }

        if (discountAmount==0 && discountType !== 'percentage' && discountType !== 'amount') {
            $('#discount_amount2').val(0);
        }
         
        var autoPaid = planPrice + lockerAmount - discountAmount;

        
       
        $('#new_plan_price').val(autoPaid);
        
       
        var difference = autoPaid - totalAmount;
        
        $('#diffrence_amount').val(difference);
        $('#diffrence_amount').removeAttr('readonly');
        $('#discount_amount2').removeAttr('readonly');
        calculatePendingAmountRenewUpgrade();
    }


    // Renew popup: the part of the learner's advance that pays this bill (0 when unticked)
    function renewAdvanceUsed(total) {
        var bal = parseFloat($('#advance_balance').val()) || 0;
        if (!(bal > 0) || !$('#use_advance_renew').is(':checked')) return 0;
        return Math.max(0, Math.min(bal, total));
    }
    $(document).on('change', '#use_advance_renew', function () { popupautoCalculatePaidAmount(); });

    // Auto Calculate for Re-New
    function popupautoCalculatePaidAmount() {
        const planPrice = parseFloat($('#plan_price_id2').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount2').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount3').val()) || 0;
        const discountType = $('#discount_type').val();
        const previous_pending = parseFloat($('#previous_pending').val()) || 0; 
        
        let discountAmountt = 0;
       
        if (discountType === 'percentage') {
            discountAmountt = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else if (discountType === 'amount') {
            discountAmountt = discountRaw;
        }

        if (discountType !== 'percentage' && discountType !== 'amount') {
            $('#discount_amount3').val("");
        }
      
        var autoPaidnew;
        if(planPrice && lockerAmount && discountAmountt){
            autoPaidnew = planPrice + lockerAmount - discountAmountt +previous_pending;
        } else if (planPrice && lockerAmount) {
            autoPaidnew = planPrice + lockerAmount + previous_pending;
        }else if (planPrice && discountAmountt) {
            autoPaidnew = planPrice - discountAmountt + previous_pending;
        } else {
            autoPaidnew = planPrice + previous_pending;
        }
        // console.log('planPrice',planPrice);
        // console.log('lockerAmount',lockerAmount);
        // console.log('discountRaw',discountRaw);
        // console.log('discountType',discountType);
        // console.log('discountAmountt',discountAmountt);
        autoPaidnew -= renewAdvanceUsed(autoPaidnew);
        
        $('#new_plan_price2').val(autoPaidnew);
        calculatePendingAmountRenew();
    }
   

    // Renew popup learner card: photo or initials, seat, plan status, plan / shift / end date
    function lrnWho(d) {
        var $m = $('#seatAllotmentModal3');
        if (!d) return;
        var name = String(d.name || ''), ini = name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase() || 'L';
        var $ava = $m.find('[data-lrn="ava"]').empty();
        if (d.profile_picture) $ava.append($('<img alt="">').attr('src', '{{ asset('') }}' + String(d.profile_picture).replace(/^\/+/, '')));
        else $ava.text(ini);
        var seat = d.floor_seat_no || d.seat_no;
        $m.find('[data-lrn="seat"] span').text(seat ? lpT('Seat') + ' ' + seat : lpT('General seat'));
        $m.find('[data-lrn="planname"]').text(d.plan_name || '—');
        $m.find('[data-lrn="shift"]').text(d.plan_type_name || '—');
        var nonExp = +d.no_expiry === 1, end = d.plan_end_date ? new Date(String(d.plan_end_date).slice(0, 10) + 'T00:00:00') : null;
        var $st = $m.find('[data-lrn="status"]');
        $m.find('[data-lrn-row="till"]').prop('hidden', !end && !nonExp);
        $m.find('[data-lrn="till"]').text(nonExp ? lpT('No expiry') : (end ? lpT('Till :date', {date: end.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}) : ''));
        // status chip: same wording as the operation pages (learner/partials/member-card): head · detail
        var put = function (tone, icon, head, sub) {
            $st.prop('hidden', false).removeClass('is-ok is-bad is-warn').addClass(tone);
            $st.find('b').text(head); $st.find('> span').text(sub || '').prop('hidden', !sub);
            $st.find('use').attr('href', String($st.find('use').attr('href') || '').replace(/#i-.*$/, '#i-' + icon));
        };
        if (nonExp || !end) { if (nonExp) put('is-ok', 'circle-check', lpT('Non-expiry seat'), ''); else $st.prop('hidden', true); return; }
        var today = new Date(); today.setHours(0, 0, 0, 0);
        var left = Math.round((end - today) / 86400000);
        var ext = parseInt($m.find('.lrn-who').attr('data-extend'), 10) || 0, extLeft = left + ext;
        var dd = function (n) { return n === 1 ? lpT(':count day', {count: n}) : lpT(':count days', {count: n}); };
        if (left < 0 && extLeft > 0) put('is-warn', 'clock', lpT('Extension'), lpT(':days left', {days: dd(extLeft)}));
        else if (left < 0 && extLeft === 0) put('is-warn', 'clock', lpT('Extension ends today'), '');
        else if (left < 0) put('is-bad', 'circle-x', lpT('Expired'), lpT(':days ago', {days: dd(Math.abs(left))}));
        else if (left === 0) put('is-warn', 'clock', lpT('Expires today'), '');
        else if (left <= 5) put('is-warn', 'clock', lpT('Expires'), lpT('in :days', {days: dd(left)}));
        else put('is-ok', 'circle-check', lpT('Active'), lpT('Expires in :days', {days: dd(left)}));
    }

    // Renew popup bill: plan + locker − discount + earlier dues = total payable; footer shows what is paid now
    function lrnPaint(plan, locker, disc, prev, total, paid) {
        var $m = $('#seatAllotmentModal3'), inr = function (n) { return '₹' + Math.round(n || 0).toLocaleString('en-IN'); };
        $m.find('[data-lrn="plan"]').text(inr(plan));
        $m.find('[data-lrn="locker"]').text('+ ' + inr(locker)); $m.find('[data-lrn-row="locker"]').prop('hidden', !(locker > 0));
        $m.find('[data-lrn="disc"]').text('− ' + inr(disc)); $m.find('[data-lrn-row="disc"]').prop('hidden', !(disc > 0));
        $m.find('[data-lrn="prev"]').text('+ ' + inr(prev)); $m.find('[data-lrn-row="prev"]').prop('hidden', !(prev > 0));
        $m.find('[data-lrn="total"]').text(inr(total));
        var later = $m.find('select[name="payment_mode"]').val() === '3';
        $m.find('[data-lrn="footK"]').text(later ? lpT('Pay later') : (paid < total ? lpT('Paying now') + ' · ' + lpT(':amount due', {amount: inr(total - paid)}) : lpT('Paying now')));
        $m.find('[data-lrn="footV"]').text(inr(later ? total : paid));
    }

    // Calculate Pending Amount on Renew Popup FORM
    function calculatePendingAmountRenew() {
        const planPrice = parseFloat($('#plan_price_id2').val()) || 0;
        const paidAmount = parseFloat($('#new_plan_price2').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount2').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount3').val()) || 0;
        const discountType = $('#discount_type').val();
        const previous_pending = parseFloat($('#previous_pending').val()) || 0; 
        let discountAmount = 0;

        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else {
            discountAmount = discountRaw;
        }

        const advanceUsed = renewAdvanceUsed(planPrice + lockerAmount - discountAmount + previous_pending);
        const effectivePaid = planPrice + lockerAmount - discountAmount + previous_pending - advanceUsed;
        const pendingAmount = effectivePaid - paidAmount;
        $('#renewAdvance [data-adv="use"]').text('− ₹' + Math.round(advanceUsed).toLocaleString('en-IN'));
        $('#seatAllotmentModal3 [data-lrn="adv"]').text('− ₹' + Math.round(advanceUsed).toLocaleString('en-IN'));
        $('#seatAllotmentModal3 [data-lrn-row="adv"]').prop('hidden', !(advanceUsed > 0));

        if (!(pendingAmount < 0)) window.lpExtraAs('#seatAllotmentModal3', 0, effectivePaid);
        if (pendingAmount > 0) {
            $('#pending_amt2').html(lpT(':amount stays due (pay later)', {amount: '₹' + Math.round(pendingAmount).toLocaleString('en-IN')}));
        } else if (pendingAmount < 0) {
            // paid more than the bill: an advance, or a higher price when picked (docs/LEARNER_ADVANCE.md)
            const asPrice = window.lpExtraAs('#seatAllotmentModal3', -pendingAmount, effectivePaid) === 'price';
            $('#pending_amt2').html('<span class="lb-adv-chip">' + (asPrice ? lpT('Price :amount', {amount: '₹' + Math.round(paidAmount).toLocaleString('en-IN')}) : lpT(':amount advance', {amount: '₹' + Math.round(-pendingAmount).toLocaleString('en-IN')})) + '</span> ' + (asPrice ? lpT('for this plan') : lpT('for the next renewal')));
        } else {
            $('#pending_amt2').html('');
        }
        // higher price picked: the bill grows to what is paid (docs/LEARNER_ADVANCE.md)
        const renewAsPrice = pendingAmount < 0 && $('#seatAllotmentModal3 [data-extra-as]:not([hidden]) input[name="extra_as"]:checked').val() === 'price';
        lrnPaint(planPrice + (renewAsPrice ? -pendingAmount : 0), lockerAmount, discountAmount, previous_pending, renewAsPrice ? paidAmount : effectivePaid, paidAmount);

        // Hide 'Pay Later' mode on partial payment (when paidAmount > 0 and pendingAmount > 0)
        const $paymentMode = $('#upgradeForm select[name="payment_mode"], #seatAllotmentModal3 select[name="payment_mode"]');
        const $payLaterOption = $paymentMode.find('option[value="3"]');

        if (paidAmount > 0 && pendingAmount > 0) {
            $payLaterOption.hide();
            if ($paymentMode.val() === '3') {
                $paymentMode.val('');
            }
        } else {
            $payLaterOption.show();
        }

        // Due date is ONLY enabled when amount is due or payment mode is Pay Later ('3')
        if (pendingAmount > 0 || $paymentMode.val() === '3') {
            $('#due_date2').prop('disabled', false).removeAttr('disabled');
            $('#due_date_star_renew').show();
        } else {
            $('#due_date2').prop('disabled', true).attr('disabled', 'disabled').val('');
            $('#due_date_star_renew').hide();
            $('#due_date2').removeClass('is-invalid');
            $('#due_date2_error').text('').hide();
        }
    }

    // Calculate Pending Amount on Renew FORM
    function calculatePendingAmountRenewUpgrade() {
        
        const planPrice = parseFloat($('#plan_price').val()) || 0;
        const paidAmount = parseFloat($('#new_plan_price').val()) || 0;
        const lockerAmount = parseFloat($('#locker_amount').val()) || 0;
        const discountRaw = parseFloat($('#discount_amount2').val()) || 0;
        const discountType = $('#discountType2').val();
        let discountAmount = 0;

        if (discountType === 'percentage') {
            discountAmount = ((planPrice + lockerAmount) * discountRaw) / 100;
        } else {
            discountAmount = discountRaw;
        }

        const effectivePaid = planPrice+lockerAmount - discountAmount;
        const pendingAmount = effectivePaid-paidAmount;
       
        

        if(pendingAmount > 0){
            $('#pending_amt3').html(lpT('Pending Amount') + ': ' + pendingAmount);
        }else if (pendingAmount < 0) {
            $('#pending_amt3').html(lpT('High price not allowed.') + pendingAmount);
        }else{
            $('#pending_amt3').html('');
        }

        console.log('lockerAmount',lockerAmount);
        console.log('discountAmount',discountAmount);
        //console.log('planPrice',planPrice); 
        console.log('effectivePaid',effectivePaid);
        console.log('pendingAmount',pendingAmount);

        if (pendingAmount > 0) {
            $('#due_date3').removeAttr('readonly');
        } else {
            $('#due_date3').attr('readonly', true);
        }
    }
     // Calculate Pending Amount on Change plan
    function calculatePendingAmountChangePlan() {

        const planPrice2 = parseFloat($('#plan_price').val()) || 0;
        const lockerAmount2 = parseFloat($('#locker_amount').val()) || 0;
        const discountType2 = $('#discountType2').val();
        const discountAmt2 = parseFloat($('#discount_amount2').val()) || 0;
        const totalAmount2 = parseFloat($('#total_amount2').val()) || 0;
        const autoPaid2 = parseFloat($('#new_plan_price').val()) || 0;

        if (discountType2 === 'percentage' ) {
            discountAmount2 = ((planPrice2 + lockerAmount2) * discountAmt2) / 100;
        } else {
            discountAmount2 = discountAmt2;
        }

        const effectivePaid2 = planPrice2 + lockerAmount2 - discountAmount2 - totalAmount2;

        const inputamt = $(this).val();
        const pendingAmount2 = effectivePaid2-inputamt;
      
        if(pendingAmount2 > 0){
            $('#pending_amt4').html(lpT('Pending Amount') + ': ' + pendingAmount2);
        }else if (pendingAmount2 < 0) {
            $('#pending_amt4').html(lpT('High price not allowed.') + pendingAmount2);
        }else{
            $('#pending_amt4').html('');
        }

      
        if (pendingAmount2 > 0) {
            $('#due_date3').removeAttr('readonly');
        } else {
            $('#due_date3').attr('readonly', true);
        }
    }



</script>


<script>
// for Waba send all function
function loadLearnerMobiles(learnerId,mobileId) {
    

    $.ajax({
        url: "{{ route('notification.getLearnerMobiles') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            learner_id: learnerId
        },
        success: function (res) {
            console.log(res.mobiles);
             let mobileSelect = $('#' + mobileId); 
            mobileSelect.empty();   // clear previous
            mobileSelect.prop('disabled', false); // enable by default

            // --- CASE 1: No mobile found ---
            if (!res.mobiles || res.mobiles.length === 0) {
                mobileSelect.append(`<option value="">${lpT('No Mobile Found')}</option>`);
                mobileSelect.prop('disabled', true);
                return;
            }

            // --- CASE 2: Only 1 mobile number ---
            if (res.mobiles.length === 1) {
                let single = res.mobiles[0];

                mobileSelect.append(`<option value="${single}" selected>${'+91-'+single}</option>`);
                mobileSelect.prop('disabled', true);  // disable the dropdown
                return;
            }

            // --- CASE 3: Multiple numbers available ---
            mobileSelect.append(`<option value="">${lpT('Select Mobile')}</option>`);
            var x = 0;
            res.mobiles.forEach(function (m) {
                x++;
                if(x===1){
                mobileSelect.append(`<option value="${m}">${'+91-'+m+' (' + lpT('primary-mobile') + ')'}</option>`);
                } else{
                mobileSelect.append(`<option value="${m}">${'+91-'+m+' (' + lpT('parent-number') + ')'}</option>`);
                }
            });
        }
    });
}
// Show Form Errors
function showFormErrors2(errors) {
    $(".is-invalid").removeClass("is-invalid");
    $(".invalid-feedback").remove();

    $.each(errors, function(key, value) {
        const field = $("[name='" + key + "']");
        field.addClass("is-invalid");
        field.after('<div class="invalid-feedback">' + value[0] + '</div>');
    });
}

// Ellipsis icon (learner has both WhatsApp + Text reminders active) opens a
// chooser modal instead of a dropdown; sync the learner_id onto both choice
// buttons before Bootstrap shows it (data-bs-toggle/target already open it).
$(document).on('click', '.open-reminder-chooser', function () {
    const learnerId = $(this).data('learner_id');
    // .data() (not .attr()) so jQuery's own data cache stays in sync - the
    // .open-waba/.open-text handlers below read via $(this).data(...).
    $('#sendReminderChooserModal').find('.chooser-action').data('learner_id', learnerId);
});

// Chooser option clicked -> let it close (data-bs-dismiss="modal" on the
// button), then open the matching send modal once the chooser has fully
// hidden, so Bootstrap doesn't stack two modal backdrops at once.
$(document).on('click', '.chooser-action', function () {
    const targetModal = $(this).data('target-modal');

    $('#sendReminderChooserModal').one('hidden.bs.modal', function () {
        $(targetModal).modal('show');
    });
});

// Free (no-API) "both" reminder icon opens a chooser modal too; the two
// options are plain wa.me/sms: links, so just point them at this row's
// already-built links before Bootstrap shows the modal.
$(document).on('click', '.open-reminder-chooser-free', function () {
    $('#freeWabaChoiceLink').attr('href', $(this).data('waba-link'));
    $('#freeTextChoiceLink').attr('href', $(this).data('text-link'));
});

$(document).on('click', '.open-waba', function () {

    let learnerId = $(this).data('learner_id');
    $('#modal_learner_id').val(learnerId);

    // Load mobiles in dropdown
    loadLearnerMobiles(learnerId,'learner_mobile_select');
});
// When template changes → get both values and render final message
$('#waba_template_select').on('change', function () {

    let learner_idm = $('#modal_learner_id').val();
    let template_id = $(this).val();

     let errors = {};

    if (!template_id) errors.template_id = [lpT("Please select a template.")];
    if (!learner_idm) errors.learner_idm = [lpT("Invalid learner ID.")];

    if (Object.keys(errors).length > 0) {
        showFormErrors2(errors);
        return; // stop here
    }

    $.ajax({
        url: "{{ route('notification.renderMessage') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            template_id: template_id,
            learner_id: learner_idm
        },
        success: function (res) {
            $('#waba_final_message').val(res.message);
        }
    });

});
$('#sendWabaMessage').on('click', function (e) {
    e.preventDefault();    
    e.stopPropagation();   
    let templateId = $('#waba_template_select').val();
    let message = $('#waba_final_message').val();
     let learner_id = $('#modal_learner_id').val();
     let mobileNo = $('#learner_mobile_select').val();
   

    let errors = {};

    if (!templateId) errors.template_id = [lpT("Please select a template.")];
    if (!mobileNo) errors.mobileNo = [lpT("Please select mobile number.")];
    if (!message) errors.message = [lpT("Message cannot be empty.")];
    if (!learner_id) errors.learner_id = [lpT("Invalid learner ID.")];

    if (Object.keys(errors).length > 0) {
        showFormErrors2(errors);
        return; // stop here
    }

    $.ajax({
        url: "{{ route('notification.sendMessage') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            learner_id: learner_id,
            template_id: templateId,
            message: message,
            mobileNo: mobileNo,
        },
        success: function (res) {
            toastr.success(lpT("Message sent successfully!"));

            $('#wabaSendModel').modal('hide');

            // Reset form
            $('#modal_learner_id').val('');
            $('#waba_template_select').val('').trigger('change');
            $('#learner_mobile_select').val('').trigger('change');
            $('#waba_final_message').val('');
        },

        error: function (xhr) {
            if (xhr.status === 422) {
                showFormErrors2(xhr.responseJSON.errors);
            } else {
                toastr.error(lpT("Something went wrong!"));
            }
        }
    });
});

// for text message
$(document).on('click', '.open-text', function () {

    let learnerId = $(this).data('learner_id');
    $('#modal_learner_id2').val(learnerId);

    // Load mobiles in dropdown
    loadLearnerMobiles(learnerId,'learner_mobile_select2');
});
// When template changes → get both values and render final message
$('#text_template_select').on('change', function () {

    let learner_id = $('#modal_learner_id2').val();
    let template_id = $(this).val();

     let errors = {};

    if (!template_id) errors.template_id = [lpT("Please select a template.")];
    if (!learner_id) errors.learner_id = [lpT("Invalid learner ID.")];

    if (Object.keys(errors).length > 0) {
        showFormErrors2(errors);
        return; // stop here
    }

    $.ajax({
        url: "{{ route('notification.renderMessage') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            template_id: template_id,
            learner_id: learner_id
        },
        success: function (res) {
            $('#text_final_message').val(res.message);
        }
    });

});
$('#sendTextMessage').on('click', function (e) {
    e.preventDefault();    
    e.stopPropagation();   
    let templateId = $('#text_template_select').val();
    let message = $('#text_final_message').val();
     let learner_id = $('#modal_learner_id2').val();
     let mobileNo = $('#learner_mobile_select2').val();

    let errors = {};

    if (!templateId) errors.template_id = [lpT("Please select a template.")];
    if (!mobileNo) errors.mobileNo = [lpT("Please select mobile number.")];
    if (!message) errors.message = [lpT("Message cannot be empty.")];
    if (!learner_id) errors.learner_id = [lpT("Invalid learner ID.")];

    if (Object.keys(errors).length > 0) {
        showFormErrors2(errors);
        return; // stop here
    }

    $.ajax({
        url: "{{ route('notification.sendMessage') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            learner_id: learner_id,
            template_id: templateId,
            message: message,
            mobileNo: mobileNo,
        },
        success: function (res) {
            toastr.success(lpT("Message sent successfully!"));

            $('#textSendModel').modal('hide');

            // Reset form
            $('#modal_learner_id2').val('');
            $('#text_template_select').val('').trigger('change');
            $('#learner_mobile_select2').val('').trigger('change');
            $('#text_final_message').val('');
        },

        error: function (xhr) {
            if (xhr.status === 422) {
                showFormErrors(xhr.responseJSON.errors);
            } else {
                toastr.error(lpT("Something went wrong!"));
            }
        }
    });
});
//Gift Days Functionality
$(document).on('click', '.giftDaysBtn', function () {

    let learner_id = $(this).data('learner_id');

    // First fetch existing gift days
    $.ajax({
        url: "{{ route('get.gift.days') }}",
        type: "POST",
        data: {
            learner_id: learner_id,
            _token: "{{ csrf_token() }}"
        },
        success: function (res) {

            let existingDays = res.total_gift_days ?? 0;

            lbmFire({
                title: lpT("Gift days"),
                html: '<p class="lbm-text">' + (existingDays > 0 ? lpT('Free days added to this learner’s plan. Change the total to add or take back days (now :count, 0 removes them all).', {count: existingDays}) : lpT('Free days added to this learner’s plan. Change the total to add or take back days.')) + '</p>',
                input: 'number',
                inputLabel: lpT('Total gift days'),
                inputValue: existingDays,   // PREFILL VALUE HERE
                inputPlaceholder: lpT('e.g. 5'),
                confirmButtonText: lpT('Save'),
                inputAttributes: {
                    min: 0,
                    step: 1,
                    inputmode: 'numeric'
                },
                iconHtml: lbmIcon('gift', 'is-gift'),
                // Save only when the total goes up or down (a whole number, 0 or more)
                didOpen: () => {
                    const input = Swal.getInput(), btn = Swal.getConfirmButton();
                    const sync = () => {
                        const raw = String(input.value).trim(), v = Number(raw);
                        const ok = raw !== '' && Number.isInteger(v) && v >= 0 && v !== Number(existingDays) && !(existingDays === 0 && v === 0);
                        btn.disabled = !ok;
                        btn.classList.toggle('is-disabled', !ok);
                    };
                    input.addEventListener('input', sync);
                    sync();
                },
                preConfirm: (value) => {
                    const v = Number(String(value).trim());
                    if (String(value).trim() === '' || !Number.isInteger(v)) {
                        Swal.showValidationMessage(lpT('Enter the number of days.'));
                        return false;
                    }
                    if (v < 0) {
                        Swal.showValidationMessage(lpT('Gift days cannot be less than 0.'));
                        return false;
                    }
                    if (v === Number(existingDays)) {
                        Swal.showValidationMessage(lpT('No change: the total is already :count.', {count: existingDays}));
                        return false;
                    }
                    return v;
                }
            }, 'primary').then((result) => {

                if (result.isConfirmed) {

                    $.ajax({
                        url: "{{ route('assign.gift.days') }}",
                        type: "POST",
                        data: {
                            learner_id: learner_id,
                            gift_days: result.value,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function (response) {
                            Swal.fire({
                                icon: "success",
                                title: lpT("Gift Days Updated!"),
                                text: lpT(response.message)
                            }).then(() => {
                                lpAfterOp();
                            });
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: "error",
                                title: lpT("Error"),
                                text: lpT((xhr.responseJSON && (xhr.responseJSON.message || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0]))) || "Something went wrong!")
                            });
                        }
                    });

                }
            });

        }
    });

});

//Frozen
$(document).on('click', '.freezDaysBtn', function () {

    let status = $(this).data('status'); // 0 = Active,1=freez 2 = unfreez
    let learnerDetail = $(this).data('learnerdetail');
    let learner_id = $(this).data('learner_id');

    let title = status == 0 
        ? lpT("Freeze this plan?")
        : lpT("Unfreeze this plan?");

    let text = status == 0 
        ? lpT("The plan pauses from today. The days it stays frozen are added to the end date when you unfreeze it.")
        : lpT("The plan starts again from today. The frozen days are added to the plan end date.");

    lbmFire({
        title: title,
        html: '<p class="lbm-text">' + text + '</p>',
        iconHtml: lbmIcon(status == 0 ? 'snowflake' : 'sun', 'is-ice'),
        confirmButtonText: status == 0 ? lpT("Freeze plan") : lpT("Unfreeze plan")
    }, 'primary').then((result) => {

        if (result.isConfirmed) {

            $.ajax({
                 url: "{{ route('freeze.unfreeze') }}",
                type: "POST",
                data: {
                    learnerDetail: learnerDetail,
                    learner_id: learner_id,
                     status: status,
                    _token: "{{ csrf_token() }}"
                },
                success: function (response) {
                    Swal.fire({
                        icon: "success",
                        title: lpT("Success"),
                        text: lpT(response.message)
                    }).then(() => {
                        lpAfterOp();
                    });
                },
                error: function () {
                    Swal.fire({
                        icon: "error",
                        title: lpT("Error"),
                        text: lpT("Something went wrong!")
                    });
                }
            });

        }
    });

});


//  end 
</script>
