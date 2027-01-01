
    

<script>
   $(document).ready(function() {
    // Hide form-fields by default
    $('.form-fields').hide();

    // Toggle form-fields and icon on button click
    $('.toggle-button').click(function() {
        $(this).closest('.master-box').find('.form-fields').toggle();
        $(this).toggleClass('fa-plus-circle fa-minus-circle');
    });

    // Initialize Flatpickr for start_time and end_time
    flatpickr("#start_time", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i", // Use 24-hour format
        time_24hr: true,
        onChange: function() {
            calculateSlotHours();
        }
    });

    flatpickr("#end_time", {
        enableTime: true,
        noCalendar: true,
        dateFormat: "H:i", // Use 24-hour format
        time_24hr: true,
        onChange: function() {
            calculateSlotHours();
        }
    });

    function calculateSlotHours() {
    var startTime = $('#start_time').val();
    var endTime = $('#end_time').val();

    if (startTime && endTime) {
        var start = new Date("1970-01-01T" + startTime + ":00Z");
        var end = new Date("1970-01-01T" + endTime + ":00Z");

        var diffInMinutes = (end - start) / 1000 / 60;

        if (diffInMinutes === 0) {
            // Start time and end time are equal, count as 24-hour slot
            $('#slot_hours').val(24);
        } else {
            if (diffInMinutes < 0) {
                diffInMinutes += 24 * 60; // Adjust for crossing midnight
            }

            var hours = Math.floor(diffInMinutes / 60);
            $('#slot_hours').val(hours); // Display only the hours
        }
    }
}

});

   

</script>

<script>
     $(document.body).off('submit', '#planForm, #planTypeForm , #operating_hour , #library_seat, #planPriceForm , #extend_hour,#floorForm')
            .on('submit', '#planForm, #planTypeForm , #operating_hour , #library_seat, #planPriceForm , #extend_hour,#library_expense,#demo-request,#library_locker,#library_exam,#categoryForm,#token_money,#floorForm', function(event) {
            event.preventDefault(); 
            var form = this;
            var formData = new FormData(form);
            var formId = $(this).attr('id');
            var url;

            url = "{{ route('master.store') }}";
            
            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                // dataType: 'json',
               success: function (response) {
               
                // Clear old validation errors
                $(".is-invalid").removeClass("is-invalid");
                $(".invalid-feedback").remove();
                $("#error-message-show").hide().text('');
                $("#success-message-show").hide().text('');

                if (response.success && response.redirect) {
                    window.location.href = response.redirect;
                    toastr.success(response.message);
                }
                
                else if (response.errors) {
                    
                    $.each(response.errors, function(key, value) {
                        var element = $("[name='" + key + "']");
                        element.addClass("is-invalid");
                        element.after('<span class="invalid-feedback" role="alert">' + value + '</span>');
                    });
                } else { console.log(response.message);
                    $("#error-message-show").text(response.message).show();
                }
            },

            error: function (xhr) {
                // Clear old validation errors
                $(".is-invalid").removeClass("is-invalid");
                $(".invalid-feedback").remove();
                $("#error-message-show").hide().text('');
                $("#success-message-show").hide().text('');

                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;

                    $.each(errors, function (key, value) {
                        let field = $(`[name="${key}"]`);

                        // Handle fields like name.0, name.1, etc.
                        if (key.includes('.')) {
                            const [baseKey, index] = key.split('.');
                            field = $(`[name="${baseKey}[]"]`).eq(index);
                        }

                        field.addClass('is-invalid');
                        field.after(`<span class="invalid-feedback" role="alert"><strong>${value[0]}</strong></span>`);
                    });
                } else {
                    alert('An unexpected error occurred.');
                }
            }

       
              
            });

            return false; 
        });
    $(document).ready(function() {
      let table = new DataTable('#datatable');
       

        $(document.body).on('click', '.plan_edit ,.plantype_edit, .hour_edit,.seat_edit,.extend_day_edit ,.planPrice_edit,.expense_edit,.locker_amount_edit', function() {
          
            var id = $(this).data('id');
              
            $(this).closest('.master-box').find('.form-fields').toggle();

            var formId = $(this).attr('class');  
          
            var modeltable=$(this).data('table');
            var redirect = $(this).data('redirect');
           
            $.ajax({
                url: '{{ route('master.edit') }}',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')
                },
                type: 'GET',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id,
                    "modeltable" :modeltable
                },

                dataType: 'json',
                success: function(response) {
                   
                  
                    if(response.Plan){
                        $('input[name="id"]').val(response.Plan.id);
                
                        $('#plan_id').val(response.Plan.plan_id);
                        $('#type').val(response.Plan.type);
                        

                        $('#savePlanBtn').text('Update Plan');
                    }
            
                    if(response.PlanType){
                       
                     
                        $('input[name="id"]').val(response.PlanType.id);
                        
                        $('#plantype_name').val(response.PlanType.day_type_id);
                        $('#start_time').val(response.PlanType.start_time);
                        $('#end_time').val(response.PlanType.end_time);
                        $('#slot_hours').val(response.PlanType.slot_hours);
                        if(response.PlanType.day_type_id == 4){
                            $('select[name="timming"]').val('Morning1');
                        } else if(response.PlanType.day_type_id == 5){
                            $('select[name="timming"]').val('Morning2');
                        } else if(response.PlanType.day_type_id == 6){
                            $('select[name="timming"]').val('Evening1');
                        } else if(response.PlanType.day_type_id == 7){ 
                            $('select[name="timming"]').val('Evening2');
                        }


                        $('#savePlanTypeBtn').text('Update Plan Type');
                         
                    }

                    if(response.PlanPrice){
                        $('input[name="id"]').val(response.PlanPrice.id);
                
                        $('#price_plan_id').val(response.PlanPrice.plan_id);
                        $('#plan_type_id').val(response.PlanPrice.plan_type_id);
                        $('#price').val(response.PlanPrice.price);
                    }

                    if(response.Hour){
                        $('input[name="id"]').val(response.Hour.id);
                        $('#hour').val(response.Hour.hour).change();
                         $('input[name="seats"]').val(response.Hour.seats);
                    }
                     if(response.Branch){
                       $('input[name="id"]').val(response.Branch.id);
                        $('input[name="extend_days"]').val(response.Branch.extend_days);
                    }

                    if(response.Seat){
                        $('input[name="seats"]').val(response.Seat);
                        
                    }
                    if(response.Expense){
                        $('input[name="id"]').val(response.Expense.id);
                
                       
                        $('input[name="name"]').val(response.Expense.name);
                    }

                
                }
            });

        });

        $(document).on('click', '.active-deactive1 , .delete1', function(e) {
            e.preventDefault();
            
            var dataId = $(this).data('id');
            var formId = $(this).attr('class');  
           
            var url = '{{ route(Auth::guard("web")->check() ? "admin.activeDeactive" : "activeDeactive", ":id") }}'.replace(':id', dataId);

            var dataTable=$(this).data('table');
        
            var $row = $(this).closest('tr'); // Get the closest table row to update it later
            console.log(dataTable);
            // Show a confirmation dialog
            if (confirm('Are you sure you want to change the status?')) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                     headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'  // add CSRF token here
                    },
                    data: {
                        dataTable: dataTable
                    },
                    success: function(response) {
                        console.log(response.status);
                        if (response.status === 'success') {
                        
                            // Update the button text with an icon using .html() instead of .text()
                            $row.find('.active-deactive').html(response.data_status === 'activated' 
                                ? '<i class="fas fa-ban"></i>' 
                                : '<i class="fas fa-check"></i>');

                            // Optionally, update the status in another column
                            $row.find('.status-column').text(response.data_status === 'activated' ? 'Active' : 'Inactive');
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function(xhr) {
                        alert('Error: ' + xhr.responseText);
                    }
                });
            }

        });


    });
   
    $(document).on('click', '.active-deactive ,.delete-btn', function (e) {
        e.preventDefault();

        let btn = $(this);
        let dataId = btn.data('id');
        let routeUrl ='{{ route("master.delete", ":id") }}'.replace(':id', dataId);
        let table = btn.data('table');
        let row = $('#row-' + dataId); 
        let deleteType = btn.hasClass('active-deactive') ? 'soft' : 'permanent';
        Swal.fire({
            title: 'Are you sure?',
            text: `you want to change the status?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: routeUrl,
                    type: 'DELETE',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        table: table,
                        deleteType:deleteType
                    },
                    success: function (response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Changed!',
                            text: response.message,
                            confirmButtonText: 'OK'
                        }).then(() => {
                            location.reload();
                        });

                    },
                    error: function (xhr) {
                          let errorMessage = 'Something went wrong while deleting.';

                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text:  errorMessage
                        });
                    }
                });
            }
        });
    });

    $(document).on('change', '.event', function () {

    let plan_id = $('#price_plan_id').val();
    let plan_type_id = $('#master_plan_type_id').val();
   

    if (plan_id !== "" && plan_type_id !== "") {

        $.ajax({
            url: "{{ route('getPricePlanwiseMaster') }}",
            method: "GET",
            data: {
                plan_id: plan_id,
                plan_type_id: plan_type_id
            },
            success: function (res) {
               
                $("#master_price").val(res); // Auto-fill price
            }
        });

    } else {
        $("#master_price").val(""); // Reset if any dropdown empty
    }
});



</script>

   



