@extends('layouts.app')

@section('content')
    <ol class="breadcrumb">
        <li class="breadcrumb-item">{{ __('invoices.invoices') }}</li>
    </ol>
    <div class="container-fluid">
        <div class="animated fadeIn">
             @include('flash::message')
             <div class="row">
                 <div class="col-lg-12">
                     <div class="card">
                         <div class="card-header">
                             <i class="fa fa-align-justify"></i>
                             {{ __('invoices.invoices') }}
                             {{-- The four header shortcut icons are hidden on request (d-none); the code stays so they can be shown again. --}}
                             <a class="pull-right d-none" href="{{ route('invoices.create') }}"><i class="fa fa-plus-square fa-lg"></i></a>
                            @noeinvoice
                             <a class="pull-right text-danger pr-2 d-none" id="massdelete" href="#" alt="Mass delete"><i class="fa fa-trash fa-lg"></i></a>
                            @endnoeinvoice
                             <a class="pull-right text-success pr-2 d-none" id="massactive" href="#" alt="Mass active"><i class="fa fa-check fa-lg"></i></a>
                             <button type="button" class="btn btn-info btn-sm pull-right mr-2" id="markpendingsync" title="{{ __('Select invoices then click to sync them to AutoCount') }}"><i class="fa fa-cloud-upload"></i> {{ __('Sync to AutoCount') }}</button>
                             <!--<a class="pull-right pr-2" id="masssyncxero" href="#" alt="Mass Sync to Xero"><i class="fa fa-refresh fa-lg"></i></a>-->
                            @einvoice
                             <button type="button" class="btn btn-primary btn-sm pull-right mr-2" onclick="submitEinvoice()" title="Submit E-Invoice">
                                <i class="fa fa-file-text-o"></i> Submit E-Invoice
                            </button>
                            <button type="button" class="btn btn-info btn-sm pull-right mr-2" onclick="submitConsolidatedEinvoice()" title="Submit Consolidated E-Invoice">
                                <i class="fa fa-files-o"></i> Submit Consolidated E-Invoice
                            </button>
                            @endeinvoice
                         </div>
                         <div class="card-body">
                             @include('invoices.table')
                              <div class="pull-right mr-3">
                                     
                              </div>
                         </div>
                     </div>
                  </div>
             </div>
         </div>
    </div>
@endsection

@push('scripts')
    <style>
        .sync-error-tip .tooltip-inner { max-width: 460px; text-align: left; white-space: normal; }
    </style>
    <script>
        // AutoCount sync errors: the full message shows on hover straight away,
        // and a click opens it in a box to read or copy.
        $('body').tooltip({
            selector: '.sync-error',
            container: 'body',
            placement: 'top',
            boundary: 'window',
            template: '<div class="tooltip sync-error-tip" role="tooltip"><div class="arrow"></div><div class="tooltip-inner"></div></div>'
        });
        $(document).on('click', '.sync-error', function(e) {
            e.stopPropagation();
            $(this).tooltip('hide');
            $.alert({
                title: 'AutoCount sync error',
                content: $('<div>').text($(this).attr('data-error') || '').html(),
                columnClass: 'medium'
            });
        });
        $(document).keyup(function(e) {
            if(e.altKey && e.keyCode == 78){
                $('.card .card-header a')[0].click();
            } 
        });
        
        $(document).on("click", "#masssave", function(e){
            var m = "";
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one row');
                return;
            }else if(window.checkboxid.length == 1){
                m = "Confirm to save 1 row"
            }else{
                m = "Confirm to save " + window.checkboxid.length + " rows!"
            }
            $.confirm({
                title: 'Save View',
                content: m,
                buttons: {
                    Yes: function() {
                        masssave(window.checkboxid);
                    },
                    No: function() {
                        return;
                    }
                }
            });
            
        });

        function masssave(ids){
            ShowLoad();
            $.ajax({
                url: "{{config('app.url')}}/invoices/masssave",
                type:"POST",
                data:{
                ids: ids
                ,_token: "{{ csrf_token() }}"
                },
                success:function(response){
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    toastr.success('Please find Save View ID: '+response, 'Save Successfully', {showEasing: "swing", hideEasing: "linear", showMethod: "fadeIn", hideMethod: "fadeOut", positionClass: "toast-bottom-right", timeOut: 0, allowHtml: true });
                },
                error: function(error) {
                    noti('e','Please contact your administrator',error.responseJSON.message)
                    HideLoad();
                }
            });
        }
        
        $(document).on("click", "#massdelete", function(e){
            var m = "";
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one row');
                return;
            }else if(window.checkboxid.length == 1){
                m = "Confirm to delete 1 row!"
            }else{
                m = "Confirm to delete " + window.checkboxid.length + " rows!"
            }
            $.confirm({
                title: 'Mass Delete',
                content: m,
                buttons: {
                    Yes: function() {
                        massdelete(window.checkboxid);
                    },
                    No: function() {
                        return;
                    }
                }
            });
        });
        
        $(document).on("click", "#massactive", function(e){
            var m = "";
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one row');
                return;
            }else if(window.checkboxid.length == 1){
                m = "Confirm to update 1 row"
            }else{
                m = "Confirm to update " + window.checkboxid.length + " rows!"
            }
            $.confirm({
                title: 'Mass Update',
                content: m,
                buttons: {
                    Completed: function() {
                        massupdatestatus(window.checkboxid,1);
                    },
                    New: function() {
                        massupdatestatus(window.checkboxid,0);
                    },
                    somethingElse: {
                        text: 'Cancel',
                        btnClass: 'btn-gray',
                        keys: ['enter', 'shift']
                    }
                }
            });
            
        });
        function massdelete(ids){
            ShowLoad();
            $.ajax({
                url: "{{config('app.url')}}/invoices/massdestroy",
                type:"POST",
                data:{
                ids: ids
                ,_token: "{{ csrf_token() }}"
                },
                success:function(response){
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    noti('s','Delete Successfully',response+' row(s) had been deleted.')
                },
                error: function(error) {
                    noti('e','Please contact your administrator',error.responseJSON.message)
                    HideLoad();
                }
            });
        }
        function massupdatestatus(ids,status){
            ShowLoad();
            $.ajax({
                url: "{{ url('/invoices/massupdatestatus') }}",
                type:"POST",
                data:{
                ids: ids,
                status: status
                ,_token: "{{ csrf_token() }}"
                },
                success:function(response){
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    noti('s','Update Successfully',response+' row(s) had been updated.')
                },
                error: function(error) {
                    noti('e','Please contact your administrator',error.responseJSON.message)
                    HideLoad();
                }
            });
        }

        $(document).on("click", "#markpendingsync", function(e){
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one row');
                return;
            }
            var m = "Mark " + window.checkboxid.length + " invoice(s) as pending sync to AutoCount?\n\n" +
                    "The AutoCount plugin pulls pending invoices every 30 seconds and creates them as DRAFT. " +
                    "Re-running is safe — invoices already synced will simply be re-queued.";
            $.confirm({
                title: 'Mark Pending Sync',
                content: m,
                buttons: {
                    Yes: function() {
                        markpendingsync(window.checkboxid);
                    },
                    No: function() {
                        return;
                    }
                }
            });
        });

        function markpendingsync(ids){
            ShowLoad();
            $.ajax({
                url: "{{ url('/invoices/markpendingsync') }}",
                type:"POST",
                data:{
                ids: ids
                ,_token: "{{ csrf_token() }}"
                },
                success:function(response){
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    noti('s','Marked Successfully',response+' invoice(s) queued for AutoCount sync.')
                },
                error: function(error) {
                    noti('e','Please contact your administrator',error.responseJSON.message)
                    HideLoad();
                }
            });
        }

        function submitEinvoice(){
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one invoice');
                return;
            }
            
            var invoices = [];
            var currencyRate = null;
            
            $.confirm({
                title: 'Submit E-Invoice',
                content: `
                    <p>Selected invoices: ` + window.checkboxid.length + `</p>
                `,
                buttons: {
                    Submit: function() {
                        window.checkboxid.forEach(function(id) {
                            invoices.push({
                                id: parseInt(id),
                                with_sg_gst: false
                            });
                        });
                        
                        submitEinvoiceRequest(invoices, currencyRate);
                    },
                    Cancel: function() {
                        return;
                    }
                }
            });
        }

        function submitConsolidatedEinvoice(){
            if(window.checkboxid.length == 0){
                noti('i','Info','Please select at least one invoice');
                return;
            }
            
            $.confirm({
                title: 'Submit Consolidated E-Invoice',
                content: `
                    <p>Selected invoices: ` + window.checkboxid.length + `</p>
                `,
                buttons: {
                    Submit: function() {
                        var currencyRate = null;
                        
                        submitConsolidatedEinvoiceRequest(window.checkboxid, currencyRate);
                    },
                    Cancel: function() {
                        return;
                    }
                }
            });
        }

        function submitEinvoiceRequest(invoices, currencyRate){
            ShowLoad();
            $.ajax({
                url: "{{ url('/einvoices/submit') }}",
                type: "POST",
                data: {
                    invoices: invoices,
                    currencyRate: currencyRate,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response){
                    HideLoad();
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    if(response.success){
                        var msg = 'E-Invoices submitted successfully!<br>';
                        if(response.results.successful.length > 0){
                            msg += 'Successful: ' + response.results.successful.length + '<br>';
                        }
                        if(response.results.failed.length > 0){
                            msg += 'Failed: ' + response.results.failed.length + '<br>';
                        }
                        noti('s','Success', msg);
                    }
                },
                error: function(error) {
                    HideLoad();
                    noti('e','Error', error.responseJSON?.message || 'Failed to submit e-invoices');
                }
            });
        }

        function submitConsolidatedEinvoiceRequest(invoiceIds, currencyRate){
            ShowLoad();
            $.ajax({
                url: "{{ url('/einvoices/submit-consolidated') }}",
                type: "POST",
                data: {
                    invoices: invoiceIds,
                    currencyRate: currencyRate,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response){
                    HideLoad();
                    window.checkboxid = [];
                    $('.buttons-reload').click();
                    if(response.success){
                        noti('s','Success', 'Consolidated E-Invoice submitted successfully!');
                    }
                },
                error: function(error) {
                    HideLoad();
                    noti('e','Error', error.responseJSON?.message || 'Failed to submit consolidated e-invoice');
                }
            });
        }
    </script>
@endpush