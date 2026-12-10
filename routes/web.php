<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\Role;
use App\Models\Customer;
use App\Models\Agent;
use App\Models\Driver;
use App\Models\Product;
use App\Models\Code;
use App\Models\SpecialPrice;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Http\Controllers\DeployWebhookController;
use App\Http\Controllers\ApiDocsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Route::view('/privacy-policy','privacy');

Route::get('/git-pull', [DeployWebhookController::class, 'pull']);
Route::get('/migrate', [DeployWebhookController::class, 'migrate']);
Route::get('/api', [ApiDocsController::class, 'index']);

// Invoice PDF link sent to customers on WhatsApp (no login; keyed link).
Route::get('/inv/{key}', [App\Http\Controllers\InvoiceController::class, 'publicPdf'])
    ->middleware('throttle:30,1')
    ->name('invoice.public');

// Route::get('/', function () {
//     return view('welcome');
// });

// Route::get('/test', function() {
// 	$role = User::where('id', 1)->firstOrFail();
//     $role->assignRole('admin');
// });


// Route::get('/import', function () {
//     DB::beginTransaction();

//     $now = now();
//     $collection = (new FastExcel)->import('public/Customer.xlsx');

//     for ($i = 0; $i < count($collection); $i++) {
//         $x = strtolower($collection[$i]['Payment Term']);
//         if ($x == 'cash') {
//             $term = 1;
//         } else if ($x == 'credit') {
//             $term = 2;
//         } else if ($x == 'online bankin') {
//             $term = 3;
//         } else if ($x == 'e-wallet') {
//             $term = 4;
//         } else if ($x == 'cheque') {
//             $term = 5;
//         }
        
//         $group_id = Code::where('code', 'customer_group')->where(DB::raw('BINARY `description`'), $collection[$i]['Group'])->value('value');

//         if (!isset($term) || $group_id == null) {
//             dd($collection[$i], $group_id);
//         }
        
//         $customer = Customer::create([
//             'code' => $collection[$i]['Code'],
//             'company' => $collection[$i]['Company'],
//             'chinese_name' => null,
//             'paymentterm' => $term,
//             'group' => $group_id,
//             'agent_id' => null,
//             'phone' => $collection[$i]['Phone'],
//             'address' => $collection[$i]['Address'],
//             'tin' => null,
//             'sst' => null,
//             'status' => $collection[$i]['Status'] == 'Active' ? 1 : 0,
//             'created_at' => $now,
//             'updated_at' => $now,
//         ]);
        
//         for ($j = 1; $j < 3; $j++) {
//             if ($collection[$i]['Product Name ' . $j] == '') {
//                 continue;
//             }
            
//             $prod_name = $collection[$i]['Product Name ' . $j];
//             if ($prod_name == 'Ice 1 ') {
//                 $prod_name = 'Ice 1';
//             }
//             $prod_name = str_replace(' ', '0', $prod_name);
            
//             $product_id = Product::where(DB::raw('BINARY `code`'), $prod_name)->value('id');
            
//             if ($product_id == null) {
//                 dd($product_id, $prod_name, $collection[$i]);
//             }
            
//             SpecialPrice::create([
//                 'product_id' => $product_id,
//                 'customer_id' => $customer->id,
//                 'price' => $collection[$i]['RM ' . $j],
//                 'status' => 1,
//             ]);
//         }
//     }
    
//     DB::commit();

//     dd('end');
// });

// Route::get('/assign', function () {
//     DB::beginTransaction();

//     $now = now();

//     $drivers = Driver::get();
//     $data = [];
//     $ids = [];
//     $group_ids = [];
//     for ($i = 0; $i < count($drivers) ;$i++) {
//         $id = str_replace('JK_', '',$drivers[$i]->employeeid);
//         $ids[] = $id;
//         $group_id = Code::where('code', 'customer_group')->where(DB::raw('BINARY `description`'), 'Kedai ' . $id)->value('value');
//         $group_ids[] = $group_id;
//         $cus = Customer::get();

//         for ($j = 0; $j < count($cus) ;$j++) {
//             $cus_group_ids = explode(',', $cus[$j]->group);
            
//             if (in_array($group_id, $cus_group_ids) == true) {
//                 DB::table('assigns')->insert([
//                     'driver_id' => $drivers[$i]->id,
//                     'customer_id' => $cus[$j]->id,
//                     'sequence' => $j,
//                     'created_at' => $now,
//                     'updated_at' => $now,
//                 ]);
//             }
//         }
//     }
//     // DB::table('assigns')->where('id', '>', 768)->delete();
    
//     DB::commit();

//     dd('end');
// });

Auth::routes();

Route::get('/clear-cache', function() {
    Artisan::call('cache:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');
    Artisan::call('route:clear');
    return 'Application cache has been cleared';
});

// Route::get('/archived', [App\Http\Controllers\ArcHomeController::class, 'index'])->name('home');

// Route::get('/scheduler/updatedo', [App\Http\Controllers\scheduler::class, 'updateDoRate']);
// Route::get('/scheduler/archiveddo', [App\Http\Controllers\scheduler::class, 'archivedDeliveryOrder']);
Route::get('/scheduler/checklorryservice', [App\Http\Controllers\scheduler::class, 'checkLorryService']);
Route::get('/scheduler/checkkelindanpermit', [App\Http\Controllers\scheduler::class, 'checkKelindanPermit']);

// Route::group(['middleware' => ['role:admin']], function() {
//     Route::resource('roles', App\Http\Controllers\RoleController::class);
//     Route::resource('codes', App\Http\Controllers\CodeController::class);
//     Route::resource('permissions', App\Http\Controllers\PermissionController::class);
// });


// Route::resource('codes', App\Http\Controllers\CodeController::class);
// Route::resource('users', UserController::class);
// Route::resource('userHasRoles', App\Http\Controllers\UserHasRoleController::class);
// Route::resource('roles', App\Http\Controllers\RoleController::class);
// Route::resource('roleHasPermissions', App\Http\Controllers\RoleHasPermissionController::class);
// Customer-facing ordering portal (separate 'customer' guard). Only the Order
// page exists for now; My Orders / Cart / checkout come later.
Route::prefix('portal')->name('portal.')->group(function () {
    // Passwordless "fast login" link the admin copies from the customer listing
    // and shares with the real customer. The token is a per-customer random
    // secret (customers.portal_token): unguessable, stable so the customer can
    // bookmark and reorder, and revocable by rotating the token (admin "reset
    // link") without breaking any other customer's link.
    Route::get('/login/{token}', [App\Http\Controllers\Portal\OrderController::class, 'magicLogin'])
        ->name('login');

    // Post-logout landing. Public (no 'customer' guard) so a just-signed-out
    // customer lands here instead of the admin login page.
    Route::view('/signed-out', 'portal.signed-out')->name('signed-out');

    Route::middleware('auth:customer')->group(function () {
        Route::get('/', function () {
            return redirect()->route('portal.order');
        });
        Route::get('/order', [App\Http\Controllers\Portal\OrderController::class, 'index'])->name('order');
        Route::get('/products', [App\Http\Controllers\Portal\OrderController::class, 'products'])->name('products');

        // My Orders (history + details). Static paths are declared before the
        // {order} wildcard so they aren't captured as an order token.
        Route::get('/my-orders', [App\Http\Controllers\Portal\OrderController::class, 'orders'])->name('orders');
        Route::get('/my-orders/feed', [App\Http\Controllers\Portal\OrderController::class, 'ordersBatch'])->name('orders.feed');
        Route::get('/my-orders/{order}', [App\Http\Controllers\Portal\OrderController::class, 'show'])->name('orders.show');
        Route::post('/my-orders/{order}/remove-off-day', [App\Http\Controllers\Portal\OrderController::class, 'removeOffDay'])->name('orders.remove-off-day');
        Route::get('/my-orders/{order}/pdf/{function}', [App\Http\Controllers\Portal\OrderController::class, 'salesOrderPdf'])->name('orders.pdf');

        // Cart (server-side, persisted) + checkout into a SalesOrder.
        Route::get('/cart', [App\Http\Controllers\Portal\CartController::class, 'index'])->name('cart');
        Route::post('/cart/add', [App\Http\Controllers\Portal\CartController::class, 'add'])->name('cart.add');
        Route::post('/cart/update', [App\Http\Controllers\Portal\CartController::class, 'update'])->name('cart.update');
        Route::post('/cart/remove', [App\Http\Controllers\Portal\CartController::class, 'remove'])->name('cart.remove');
        Route::post('/cart/submit', [App\Http\Controllers\Portal\CartController::class, 'submit'])->name('cart.submit');

        Route::post('/logout', [App\Http\Controllers\Portal\OrderController::class, 'logout'])->name('logout');
    });
});

Route::group(['middleware' => ['auth']], function() {
    Route::get('/', [App\Http\Controllers\InvoiceController::class, 'index']);
    Route::get('/home', [App\Http\Controllers\InvoiceController::class, 'index'])->name('home');
    // Route::post('/home/getProductDelivered', [App\Http\Controllers\HomeController::class, 'getProductDelivered']);
    Route::post('/home/getTotalSales', [App\Http\Controllers\HomeController::class, 'getTotalSales']);
    Route::post('/home/getTotalSalesQty', [App\Http\Controllers\HomeController::class, 'getTotalSalesQty']);
    // Route::post('/home/getDriverPerformance', [App\Http\Controllers\HomeController::class, 'getDriverPerformance']);
    // Route::post('/home/getDriverList', [App\Http\Controllers\HomeController::class, 'getDriverList']);
    // Route::post('/home/getProductType', [App\Http\Controllers\HomeController::class, 'getProductType']);
    // Route::resource('saveviews', App\Http\Controllers\saveviewsController::class);
    // Route::post('/saveviews/massdestroy', [App\Http\Controllers\saveviewsController::class, 'massdestroy']);
    // Route::get('/saveviews/view/{id}', [App\Http\Controllers\saveviewsController::class, 'view'])->name('showview');
    // Delivery Order is now implemented under the 'permission:invoice' group below
    // (see Sales Order / Delivery Order routes), replacing this old dead scaffolding.
    // Route::group(['middleware' => ['permission:loan']], function() {
    //     Route::resource('loans', App\Http\Controllers\LoanController::class);
    //     Route::post('loans/{loan}/start', [App\Http\Controllers\LoanController::class, 'start'])->name('loans.start');
    //     Route::post('/loanPayment/getPaymentDetails', [App\Http\Controllers\LoanpaymentController::class, 'getPaymentDetails']);
    //     Route::post('/loans/masssave', [App\Http\Controllers\LoanController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:loanpayment']], function() {
    //     Route::resource('loanpayments', App\Http\Controllers\LoanpaymentController::class);
    //     Route::post('/loanpayments/massdestroy', [App\Http\Controllers\LoanpaymentController::class, 'massdestroy']);
    //     Route::post('/loanpayments/massupdatestatus', [App\Http\Controllers\LoanpaymentController::class, 'massupdatestatus']);
    //     Route::post('/loanpayments/masssave', [App\Http\Controllers\LoanpaymentController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:paymentdetail']], function() {
    //     Route::resource('paymentdetails', App\Http\Controllers\paymentdetailController::class);
    //     Route::post('/paymentdetails/massgenerate', [App\Http\Controllers\paymentdetailController::class, 'massgenerate']);
    //     Route::post('/paymentdetails/generate', [App\Http\Controllers\paymentdetailController::class, 'generate']);
    //     Route::post('/paymentdetails/getGenerateDetails', [App\Http\Controllers\paymentdetailController::class, 'getGenerateDetails']);
    //     Route::post('/paymentdetails/massdestroy', [App\Http\Controllers\paymentdetailController::class, 'massdestroy']);
    //     Route::post('/paymentdetails/masssave', [App\Http\Controllers\paymentdetailController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:compound']], function() {
    //     Route::resource('compounds', App\Http\Controllers\CompoundController::class);
    //     Route::post('/compounds/massdestroy', [App\Http\Controllers\CompoundController::class, 'massdestroy']);
    //     Route::post('/compounds/massupdatestatus', [App\Http\Controllers\CompoundController::class, 'massupdatestatus']);
    //     Route::post('/compounds/masssave', [App\Http\Controllers\CompoundController::class, 'masssave']);
    //     Route::post('/compounds/getLorryPermitHolder', [App\Http\Controllers\CompoundController::class, 'getLorryPermitHolder']);
    // });
    // Route::group(['middleware' => ['permission:advance']], function() {
    //     Route::resource('advances', App\Http\Controllers\AdvanceController::class);
    //     Route::post('/advances/massdestroy', [App\Http\Controllers\AdvanceController::class, 'massdestroy']);
    //     Route::post('/advances/massupdatestatus', [App\Http\Controllers\AdvanceController::class, 'massupdatestatus']);
    //     Route::post('/advances/masssave', [App\Http\Controllers\AdvanceController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:claim']], function() {
    //     Route::resource('claims', App\Http\Controllers\ClaimController::class);
    //     Route::post('/claims/getDOList', [App\Http\Controllers\ClaimController::class, 'getDOList']);
    //     Route::post('/claims/massdestroy', [App\Http\Controllers\ClaimController::class, 'massdestroy']);
    //     Route::post('/claims/massupdatestatus', [App\Http\Controllers\ClaimController::class, 'massupdatestatus']);
    //     Route::post('/claims/masssave', [App\Http\Controllers\ClaimController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:bonus']], function() {
    //     Route::resource('bonuses', App\Http\Controllers\BonusController::class);
    //     Route::post('/bonuses/massdestroy', [App\Http\Controllers\BonusController::class, 'massdestroy']);
    //     Route::post('/bonuses/massupdatestatus', [App\Http\Controllers\BonusController::class, 'massupdatestatus']);
    //     Route::post('/bonuses/masssave', [App\Http\Controllers\BonusController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:price']], function() {
    //     Route::resource('prices', App\Http\Controllers\PriceController::class);
    //     Route::post('/prices/massdestroy', [App\Http\Controllers\PriceController::class, 'massdestroy']);
    //     Route::post('/prices/massupdatestatus', [App\Http\Controllers\PriceController::class, 'massupdatestatus']);
    //     Route::post('/prices/masssave', [App\Http\Controllers\PriceController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:item']], function() {
    //     Route::resource('items', App\Http\Controllers\ItemController::class);
    //     Route::post('/items/massdestroy', [App\Http\Controllers\ItemController::class, 'massdestroy']);
    //     Route::post('/items/massupdatestatus', [App\Http\Controllers\ItemController::class, 'massupdatestatus']);
    //     Route::post('/items/masssave', [App\Http\Controllers\ItemController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:location']], function() {
    //     Route::resource('locations', App\Http\Controllers\LocationController::class);
    //     Route::post('/locations/massdestroy', [App\Http\Controllers\LocationController::class, 'massdestroy']);
    //     Route::post('/locations/massupdatestatus', [App\Http\Controllers\LocationController::class, 'massupdatestatus']);
    //     Route::post('/locations/masssave', [App\Http\Controllers\LocationController::class, 'masssave']);
    // });
    // Route::group(['middleware' => ['permission:vendor']], function() {
    //     Route::resource('vendors', App\Http\Controllers\VendorController::class);
    //     Route::post('/vendors/massdestroy', [App\Http\Controllers\VendorController::class, 'massdestroy']);
    //     Route::post('/vendors/massupdatestatus', [App\Http\Controllers\VendorController::class, 'massupdatestatus']);
    //     Route::post('/vendors/masssave', [App\Http\Controllers\VendorController::class, 'masssave']);
    //     Route::get('/reports/vendoroneview/{id}/{datefrom}/{dateto}', [App\Http\Controllers\ReportController::class, 'vendoroneview'])->name('vendoroneview');
    //     Route::get('/reports/getVendoroneviewPDF/{id}/{datefrom}/{dateto}/{function}', [App\Http\Controllers\ReportController::class, 'getVendoroneviewPDF'])->name('getVendoroneviewPDF');
    // });
    // Activity log: not in the menu, open /activity-logs directly.
    Route::get('/activity-logs', [App\Http\Controllers\ActivityLogController::class, 'index'])->middleware('permission:user')->name('activity-logs.index');
    Route::group(['middleware' => ['permission:report']], function() {
        Route::get('/reports/daily-sales', [App\Http\Controllers\ReportController::class, 'dailySalesForm'])->name('reports.daily-sales');
        Route::post('/reports/daily-sales/pdf', [App\Http\Controllers\ReportController::class, 'dailySalesPdf'])->name('reports.daily-sales.pdf');
        Route::get('/reports/payment-collection', [App\Http\Controllers\ReportController::class, 'paymentCollectionForm'])->name('reports.payment-collection');
        Route::post('/reports/payment-collection/pdf', [App\Http\Controllers\ReportController::class, 'paymentCollectionPdf'])->name('reports.payment-collection.pdf');
        Route::get('/reports/commission', [App\Http\Controllers\ReportController::class, 'commissionForm'])->name('reports.commission');
        Route::post('/reports/commission', [App\Http\Controllers\ReportController::class, 'commissionShow'])->name('reports.commission.show');
        Route::get('/reports/do-summary', [App\Http\Controllers\ReportController::class, 'doSummaryForm'])->name('reports.do-summary');
        Route::post('/reports/do-summary', [App\Http\Controllers\ReportController::class, 'doSummaryShow'])->name('reports.do-summary.show');
        Route::post('/reports/do-summary/pdf', [App\Http\Controllers\ReportController::class, 'doSummaryPdf'])->name('reports.do-summary.pdf');
        Route::get('/reports/inventory-balance', [App\Http\Controllers\ReportController::class, 'inventoryBalance'])->name('reports.inventory-balance');
        Route::get('/reports/packing-list', [App\Http\Controllers\ReportController::class, 'packingListForm'])->name('reports.packing-list');
        Route::post('/reports/packing-list/pdf', [App\Http\Controllers\ReportController::class, 'packingListPdf'])->name('reports.packing-list.pdf');
        Route::resource('reports', App\Http\Controllers\ReportController::class);
        Route::post('/reports/run', [App\Http\Controllers\ReportController::class, 'run']);
        Route::get('/showreport/{id}', [App\Http\Controllers\ReportController::class, 'report'])->name('showreport');
        Route::get('/report/sellerinformationrecord', [App\Http\Controllers\ReportController::class, 'seller_information_record'])->name('seller_information_record');
        Route::get('/report/customerstatementofaccount', [App\Http\Controllers\ReportController::class, 'customer_statement_of_account'])->name('customer_statement_of_account');
        Route::get('/report/daily_sales_report_excel', [App\Http\Controllers\ReportController::class, 'daily_sales_report_excel'])->name('daily_sales_report_excel');

    });
    // Route::group(['middleware' => ['permission:report|paymentdetail']], function() {
    //     Route::resource('reports', App\Http\Controllers\ReportController::class);
    //     Route::post('/reports/run', [App\Http\Controllers\ReportController::class, 'run']);
        // Route::resource('reportdetails', App\Http\Controllers\ReportdetailController::class);
    //     Route::get('/showreport/{id}', [App\Http\Controllers\ReportController::class, 'report'])->name('showreport');
    //     Route::get('/reports/paymentoneview/{id}', [App\Http\Controllers\ReportController::class, 'paymentoneview'])->name('paymentoneview');
    //     // Route::get('/reports/paymentoneviewtemplate/{id}', [App\Http\Controllers\ReportController::class, 'paymentoneviewtemplate'])->name('paymentoneviewtemplate');
    //     Route::get('/reports/getPaymentoneviewPDF/{id}/{function}', [App\Http\Controllers\ReportController::class, 'getPaymentoneviewPDF'])->name('getPaymentoneviewPDF');
    //     Route::get('/newreports', [App\Http\Controllers\ReportController::class, 'newreport'])->name('newreport');
    //     Route::get('/report/massDownloadPaymentoneviewPDF/{ids}', [App\Http\Controllers\ReportController::class, 'massDownloadPaymentoneviewPDF'])->name('massDownloadPaymentoneviewPDF');
    // });
    // Route::group(['middleware' => ['permission:commissionbyvendor']], function() {
    //     Route::resource('commissionByVendors', App\Http\Controllers\CommissionByVendorsController::class);
    //     Route::post('/commissionByVendors/massdestroy', [App\Http\Controllers\CommissionByVendorsController::class, 'massdestroy']);
    //     Route::post('/commissionByVendors/massupdatestatus', [App\Http\Controllers\CommissionByVendorsController::class, 'massupdatestatus']);
    //     Route::post('/commissionByVendors/masssave', [App\Http\Controllers\CommissionByVendorsController::class, 'masssave']);
    // });

    Route::group(['middleware' => ['permission:lorry']], function() {
        Route::resource('lorries', App\Http\Controllers\LorryController::class);
        Route::post('/lorries/massdestroy', [App\Http\Controllers\LorryController::class, 'massdestroy']);
        Route::post('/lorries/massupdatestatus', [App\Http\Controllers\LorryController::class, 'massupdatestatus']);
        Route::resource('servicedetails', App\Http\Controllers\servicedetailsController::class);
        Route::post('/servicedetails/massdestroy', [App\Http\Controllers\servicedetailsController::class, 'massdestroy']);
        Route::post('/servicedetails/getTyreServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getTyreServiceInfo']);
        Route::post('/servicedetails/getInsuranceServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getInsuranceServiceInfo']);
        Route::post('/servicedetails/getPermitServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getPermitServiceInfo']);
        Route::post('/servicedetails/getRoadtaxServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getRoadtaxServiceInfo']);
        Route::post('/servicedetails/getInspectionServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getInspectionServiceInfo']);
        Route::post('/servicedetails/getOtherServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getOtherServiceInfo']);
        Route::post('/servicedetails/getFireExtinguisherServiceInfo', [App\Http\Controllers\servicedetailsController::class, 'getFireExtinguisherServiceInfo']);
    });
    Route::group(['middleware' => ['permission:driver']], function() {
        Route::get('/drivers/{id}/sequence', [App\Http\Controllers\DriverController::class, 'sequence'])->name('drivers.sequence');
        Route::get('/drivers/{id}/assign', [App\Http\Controllers\DriverController::class, 'assign'])->name('drivers.assign');
        Route::post('/drivers/{id}/addassign', [App\Http\Controllers\DriverController::class, 'addassign'])->name('drivers.addassign');
        Route::post('/drivers/{id}/assign-sequence', [App\Http\Controllers\DriverController::class, 'saveAssignSequence'])->name('drivers.assign.sequence');
        Route::delete('/drivers/{id}/deleteassign', [App\Http\Controllers\DriverController::class, 'deleteassign'])->name('drivers.deleteassign');
        Route::resource('drivers', App\Http\Controllers\DriverController::class);
        Route::post('/drivers/massdestroy', [App\Http\Controllers\DriverController::class, 'massdestroy']);
        Route::post('/drivers/massupdatestatus', [App\Http\Controllers\DriverController::class, 'massupdatestatus']);
        Route::get('/driverLocations/getDriverSummary', [App\Http\Controllers\DriverLocationController::class, 'getDriverSummary'])->name('driverLocations.getDriverSummary');
        Route::resource('driverLocations', App\Http\Controllers\DriverLocationController::class);
        Route::delete('/mobileErrorLogs/clear', [App\Http\Controllers\MobileErrorLogController::class, 'clear'])->name('mobileErrorLogs.clear');
        Route::get('/mobileErrorLogs', [App\Http\Controllers\MobileErrorLogController::class, 'index'])->name('mobileErrorLogs.index');
        Route::get('/mobileErrorLogs/{id}', [App\Http\Controllers\MobileErrorLogController::class, 'show'])->name('mobileErrorLogs.show');
        Route::delete('/mobileErrorLogs/{id}', [App\Http\Controllers\MobileErrorLogController::class, 'destroy'])->name('mobileErrorLogs.destroy');
        // Not in the side menu on purpose - these two are for checking bugs, not a feature for regular admin users.
        Route::delete('/apiLogs/clear', [App\Http\Controllers\ApiLogController::class, 'clear'])->name('apiLogs.clear');
        Route::get('/apiLogs', [App\Http\Controllers\ApiLogController::class, 'index'])->name('apiLogs.index');
        Route::get('/apiLogs/{id}', [App\Http\Controllers\ApiLogController::class, 'show'])->name('apiLogs.show');
        Route::delete('/apiLogs/{id}', [App\Http\Controllers\ApiLogController::class, 'destroy'])->name('apiLogs.destroy');
    });
    Route::group(['middleware' => ['permission:kelindan']], function() {
        Route::resource('kelindans', App\Http\Controllers\KelindanController::class);
        Route::post('/kelindans/massdestroy', [App\Http\Controllers\KelindanController::class, 'massdestroy']);
        Route::post('/kelindans/massupdatestatus', [App\Http\Controllers\KelindanController::class, 'massupdatestatus']);
    });
    Route::group(['middleware' => ['permission:agent']], function() {
        Route::resource('agents', App\Http\Controllers\AgentController::class);
        Route::post('/agents/getattachment', [App\Http\Controllers\AgentController::class, 'getattachment']);
        Route::post('/agents/addattachment', [App\Http\Controllers\AgentController::class, 'addattachment']);
        Route::post('/agents/massdestroy', [App\Http\Controllers\AgentController::class, 'massdestroy']);
        Route::post('/agents/massupdatestatus', [App\Http\Controllers\AgentController::class, 'massupdatestatus']);
    });
    Route::group(['middleware' => ['permission:supervisor']], function() {
        Route::resource('supervisors', App\Http\Controllers\SupervisorController::class);
        Route::post('/supervisors/massdestroy', [App\Http\Controllers\SupervisorController::class, 'massdestroy']);
        Route::post('/supervisors/massupdatestatus', [App\Http\Controllers\SupervisorController::class, 'massupdatestatus']);
    });
    Route::group(['middleware' => ['permission:product']], function() {
        Route::get('/products/sync-xero', [App\Http\Controllers\ProductController::class, 'syncXero']);
        Route::get('/products/arrange', [App\Http\Controllers\ProductController::class, 'arrange'])->name('products.arrange');
        Route::post('/products/arrange', [App\Http\Controllers\ProductController::class, 'savearrange'])->name('products.savearrange');
        Route::resource('products', App\Http\Controllers\ProductController::class);
        Route::post('/products/massdestroy', [App\Http\Controllers\ProductController::class, 'massdestroy']);
        Route::post('/products/massupdatestatus', [App\Http\Controllers\ProductController::class, 'massupdatestatus']);
        Route::resource('productTypes', App\Http\Controllers\ProductTypeController::class)->except(['show']);
    });
    Route::group(['middleware' => ['permission:customer']], function() {
        Route::get('/customers/sync-xero', [App\Http\Controllers\CustomerController::class, 'syncXero']);
        Route::get('/customers/{id}/portal-login', [App\Http\Controllers\CustomerController::class, 'portalLogin'])->name('customers.portal-login');
        Route::post('/customers/{id}/reset-portal-link', [App\Http\Controllers\CustomerController::class, 'resetPortalLink'])->name('customers.reset-portal-link');
        Route::resource('customers', App\Http\Controllers\CustomerController::class);
        Route::post('/customers/massdestroy', [App\Http\Controllers\CustomerController::class, 'massdestroy']);
        Route::post('/customers/massupdatestatus', [App\Http\Controllers\CustomerController::class, 'massupdatestatus']);
    });
    Route::group(['middleware' => ['permission:company']], function() {
        Route::resource('companies', App\Http\Controllers\CompanyController::class);
        Route::post('/companies/massdestroy', [App\Http\Controllers\CompanyController::class, 'massdestroy']);
    });
    // Special Prices disabled: pricing is driven by the customer's AutoCount
    // price category now. Routes commented out (feature hidden/non-operational)
    // but SpecialPriceController and its views/model are kept so it can be
    // switched back on by uncommenting.
    // Route::group(['middleware' => ['permission:specialprice']], function() {
    //     Route::resource('specialPrices', App\Http\Controllers\SpecialPriceController::class);
    //     Route::post('/specialPrices/massdestroy', [App\Http\Controllers\SpecialPriceController::class, 'massdestroy']);
    //     Route::post('/specialPrices/massupdatestatus', [App\Http\Controllers\SpecialPriceController::class, 'massupdatestatus']);
    // });
    Route::group(['middleware' => ['permission:foc']], function() {
        Route::resource('focs', App\Http\Controllers\focController::class);
        Route::post('/focs/massdestroy', [App\Http\Controllers\focController::class, 'massdestroy']);
        Route::post('/focs/massupdatestatus', [App\Http\Controllers\focController::class, 'massupdatestatus']);
    });
    Route::group(['middleware' => ['permission:assign']], function() {
        Route::get('/assigns/masscreate', [App\Http\Controllers\AssignController::class, 'masscreate'])->name('assigns.masscreate');
        Route::post('/assigns/massstore', [App\Http\Controllers\AssignController::class, 'massstore'])->name('assigns.massstore');
        Route::resource('assigns', App\Http\Controllers\AssignController::class);
        Route::post('/assigns/massdestroy', [App\Http\Controllers\AssignController::class, 'massdestroy']);
        Route::post('/customerfindgroup', [App\Http\Controllers\AssignController::class, 'customerfindgroup'])->name('assigns.customerfindgroup');
    });
    Route::group(['middleware' => ['permission:invoice']], function() {
        //Invoice
        Route::get('/invoices/sync-xero', [App\Http\Controllers\InvoiceController::class, 'syncXero']);
        Route::get('/invoices/{id}/detail', [App\Http\Controllers\InvoiceController::class, 'detail'])->name('invoices.detail');
        Route::post('/invoices/{id}/adddetail', [App\Http\Controllers\InvoiceController::class, 'adddetail'])->name('invoices.adddetail');
        Route::delete('/invoices/{id}/deletedetail', [App\Http\Controllers\InvoiceController::class, 'deletedetail'])->name('invoices.deletedetail');
        Route::post('/invoices/{id}/discount', [App\Http\Controllers\InvoiceController::class, 'setdiscount'])->name('invoices.discount');
        Route::get('/invoices/customer/{id}', [App\Http\Controllers\InvoiceController::class, 'getcustomer']);
        Route::resource('invoices', App\Http\Controllers\InvoiceController::class);
        Route::post('/invoices/massdestroy', [App\Http\Controllers\InvoiceController::class, 'massdestroy']);
        Route::post('/invoices/massupdatestatus', [App\Http\Controllers\InvoiceController::class, 'massupdatestatus']);
        Route::post('/invoices/markpendingsync', [App\Http\Controllers\InvoiceController::class, 'markpendingsync']);
        //AutoCount sync settings (nightly batch time)
        Route::get('/settings/autocount', [App\Http\Controllers\SettingController::class, 'autocount'])->name('settings.autocount');
        Route::post('/settings/autocount', [App\Http\Controllers\SettingController::class, 'updateAutocount'])->name('settings.autocount.update');
        //Invoice Detail
        Route::get('invoiceDetails/getprice/{invoice_id}/{product_id}', [App\Http\Controllers\InvoiceDetailController::class, 'getprice']);
        Route::resource('invoiceDetails', App\Http\Controllers\InvoiceDetailController::class);
        Route::post('/invoiceDetails/massdestroy', [App\Http\Controllers\InvoiceDetailController::class, 'massdestroy']);
        //Invoice Payment
        Route::get('/invoicePayments/customer-invoices/{id}', [App\Http\Controllers\InvoicePaymentController::class, 'getcustomerinvoice']);
        Route::post('invoicePayments/updatepayment/{id}', [App\Http\Controllers\InvoicePaymentController::class, 'updatepayment']);
        Route::get('invoicePayments/getpayment/{id}', [App\Http\Controllers\InvoicePaymentController::class, 'getpayment']);
        Route::get('invoicePayments/getinvoice', [App\Http\Controllers\InvoicePaymentController::class, 'getinvoice']);
        Route::resource('invoicePayments', App\Http\Controllers\InvoicePaymentController::class);
        Route::post('/invoicePayments/massupdatestatus', [App\Http\Controllers\InvoicePaymentController::class, 'massupdatestatus']);
        //Print Invoice
        Route::get('/print/invoices/getInvoiceViewPDF/{id}/{function}', [App\Http\Controllers\InvoiceController::class, 'getInvoiceViewPDF'])->name('invoice.print');
        //Print Receipt
        Route::get('/print/invoicePayments/getReceiptViewPDF/{id}/{function}', [App\Http\Controllers\InvoicePaymentController::class, 'getReceiptViewPDF'])->name('invoicePayments.print');

        //E-Invoice
        Route::get('/einvoices', [App\Http\Controllers\EInvoiceController::class, 'index'])->name('einvoices.index');
        Route::post('/einvoices/submit', [App\Http\Controllers\EInvoiceController::class, 'submit'])->name('einvoices.submit');
        Route::post('/einvoices/submit-consolidated', [App\Http\Controllers\EInvoiceController::class, 'submitConsolidated'])->name('einvoices.submit-consolidated');
        Route::get('/einvoices/{id}', [App\Http\Controllers\EInvoiceController::class, 'show'])->name('einvoices.show');
        Route::get('/einvoices/{id}/view-document', [App\Http\Controllers\EInvoiceController::class, 'viewDocument'])->name('einvoices.view-document');
        Route::post('/einvoices/{id}/cancel', [App\Http\Controllers\EInvoiceController::class, 'cancelDocument'])->name('einvoices.cancel');
        Route::post('/einvoices/{id}/refresh-status', [App\Http\Controllers\EInvoiceController::class, 'refreshStatus'])->name('einvoices.refresh-status');
        Route::get('/einvoices/{id}/details', [App\Http\Controllers\EInvoiceController::class, 'getFullDetails'])->name('einvoices.details');
        Route::get('/consolidated-einvoices', [App\Http\Controllers\EInvoiceController::class, 'indexConsolidated'])->name('consolidated-einvoices.index');
        Route::get('/consolidated-einvoices/{id}', [App\Http\Controllers\EInvoiceController::class, 'showConsolidated'])->name('consolidated-einvoices.show');
        Route::get('/consolidated-einvoices/{id}/view-document', [App\Http\Controllers\EInvoiceController::class, 'viewConsolidatedDocument'])->name('consolidated-einvoices.view-document');
        Route::post('/consolidated-einvoices/{id}/cancel', [App\Http\Controllers\EInvoiceController::class, 'cancelConsolidatedDocument'])->name('consolidated-einvoices.cancel');
        Route::post('/consolidated-einvoices/{id}/refresh-status', [App\Http\Controllers\EInvoiceController::class, 'refreshConsolidatedStatus'])->name('consolidated-einvoices.refresh-status');
        Route::get('/consolidated-einvoices/{id}/details', [App\Http\Controllers\EInvoiceController::class, 'getConsolidatedFullDetails'])->name('consolidated-einvoices.details');

        //Credit Note
        Route::get('/credit-notes', [App\Http\Controllers\CreditNoteController::class, 'index'])->name('credit-notes.index');
        Route::get('/credit-notes/create', [App\Http\Controllers\CreditNoteController::class, 'create'])->name('credit-notes.create');
        Route::match(['get', 'post'], '/credit-notes/select-customer', [App\Http\Controllers\CreditNoteController::class, 'selectCustomer'])->name('credit-notes.select-customer');
        Route::post('/credit-notes/select-currency', [App\Http\Controllers\CreditNoteController::class, 'selectCurrency'])->name('credit-notes.select-currency');
        Route::post('/credit-notes/select-einvoice', [App\Http\Controllers\CreditNoteController::class, 'selectEinvoice'])->name('credit-notes.select-einvoice');
        Route::post('/credit-notes/update-einvoice', [App\Http\Controllers\CreditNoteController::class, 'updateEinvoice'])->name('credit-notes.update-einvoice');
        Route::post('/credit-notes/submit', [App\Http\Controllers\CreditNoteController::class, 'submitNote'])->name('credit-notes.submit');
        Route::post('/credit-notes', [App\Http\Controllers\CreditNoteController::class, 'store'])->name('credit-notes.store');
        Route::get('/credit-notes/{id}', [App\Http\Controllers\CreditNoteController::class, 'show'])->name('credit-notes.show');
        Route::post('/credit-notes/{id}/cancel', [App\Http\Controllers\CreditNoteController::class, 'cancel'])->name('credit-notes.cancel');

        // Debit Note Routes
        Route::get('/debit-notes', [App\Http\Controllers\DebitNoteController::class, 'index'])->name('debit-notes.index');
        Route::get('/debit-notes/create', [App\Http\Controllers\DebitNoteController::class, 'create'])->name('debit-notes.create');
        Route::match(['get', 'post'], '/debit-notes/select-customer', [App\Http\Controllers\DebitNoteController::class, 'selectCustomer'])->name('debit-notes.select-customer');
        Route::post('/debit-notes/select-currency', [App\Http\Controllers\DebitNoteController::class, 'selectCurrency'])->name('debit-notes.select-currency');
        Route::post('/debit-notes/select-einvoice', [App\Http\Controllers\DebitNoteController::class, 'selectEinvoice'])->name('debit-notes.select-einvoice');
        Route::post('/debit-notes/update-einvoice', [App\Http\Controllers\DebitNoteController::class, 'updateEinvoice'])->name('debit-notes.update-einvoice');
        Route::post('/debit-notes/submit', [App\Http\Controllers\DebitNoteController::class, 'submitNote'])->name('debit-notes.submit');
        Route::post('/debit-notes', [App\Http\Controllers\DebitNoteController::class, 'store'])->name('debit-notes.store');
        Route::get('/debit-notes/{id}', [App\Http\Controllers\DebitNoteController::class, 'show'])->name('debit-notes.show');
        Route::post('/debit-notes/{id}/cancel', [App\Http\Controllers\DebitNoteController::class, 'cancel'])->name('debit-notes.cancel');

    });
    Route::group(['middleware' => ['permission:invoice']], function() {
        //Sales Order
        Route::get('/salesOrders/{id}/detail', [App\Http\Controllers\SalesOrderController::class, 'detail'])->name('salesOrders.detail');
        Route::post('/salesOrders/{id}/adddetail', [App\Http\Controllers\SalesOrderController::class, 'adddetail'])->name('salesOrders.adddetail');
        Route::delete('/salesOrders/{id}/deletedetail', [App\Http\Controllers\SalesOrderController::class, 'deletedetail'])->name('salesOrders.deletedetail');
        Route::get('/salesOrders/customer/{id}', [App\Http\Controllers\SalesOrderController::class, 'getcustomer']);
        Route::get('/salesOrders/getprice/{salesorder_id}/{product_id}', [App\Http\Controllers\SalesOrderController::class, 'getprice']);
        Route::get('/salesOrders/{id}/convertitems', [App\Http\Controllers\SalesOrderController::class, 'convertitems'])->name('salesOrders.convertitems');
        Route::post('/salesOrders/convert', [App\Http\Controllers\SalesOrderController::class, 'convert'])->name('salesOrders.convert');
        Route::post('/salesOrders/{id}/remove-off-day', [App\Http\Controllers\SalesOrderController::class, 'removeOffDay'])->name('salesOrders.remove-off-day');
        Route::resource('salesOrders', App\Http\Controllers\SalesOrderController::class);
        Route::post('/salesOrders/massdestroy', [App\Http\Controllers\SalesOrderController::class, 'massdestroy']);
        Route::get('/print/salesOrders/getSoViewPDF/{id}/{function}', [App\Http\Controllers\SalesOrderController::class, 'getSoViewPDF'])->name('salesorder.print');

        //Delivery Order
        Route::get('/deliveryOrders/{id}/detail', [App\Http\Controllers\DeliveryOrderController::class, 'detail'])->name('deliveryOrders.detail');
        Route::post('/deliveryOrders/{id}/adddetail', [App\Http\Controllers\DeliveryOrderController::class, 'adddetail'])->name('deliveryOrders.adddetail');
        Route::delete('/deliveryOrders/{id}/deletedetail', [App\Http\Controllers\DeliveryOrderController::class, 'deletedetail'])->name('deliveryOrders.deletedetail');
        Route::get('/deliveryOrders/customer/{id}', [App\Http\Controllers\DeliveryOrderController::class, 'getcustomer']);
        Route::get('/deliveryOrders/getprice/{deliveryorder_id}/{product_id}', [App\Http\Controllers\DeliveryOrderController::class, 'getprice']);
        Route::post('/deliveryOrders/combine-convert', [App\Http\Controllers\DeliveryOrderController::class, 'combineConvert'])->name('deliveryOrders.combine-convert');
        // Weekly / monthly billing: all pending DOs of those customers -> one invoice each.
        Route::get('/deliveryOrders/billing/preview', [App\Http\Controllers\DeliveryOrderController::class, 'billingPreview'])->name('deliveryOrders.billingPreview');
        Route::post('/deliveryOrders/billing/convert', [App\Http\Controllers\DeliveryOrderController::class, 'billingConvert'])->name('deliveryOrders.billingConvert');
        Route::resource('deliveryOrders', App\Http\Controllers\DeliveryOrderController::class);
        // Documents made on a driver's phone without signal that need a look.
        Route::get('/offlineReview', [App\Http\Controllers\OfflineReviewController::class, 'index'])->name('offlineReview.index');
        Route::post('/offlineReview/{kind}/{id}/done', [App\Http\Controllers\OfflineReviewController::class, 'done'])->name('offlineReview.done');
        Route::post('/deliveryOrders/massdestroy', [App\Http\Controllers\DeliveryOrderController::class, 'massdestroy']);
        Route::get('/print/deliveryOrders/getDoViewPDF/{id}/{function}', [App\Http\Controllers\DeliveryOrderController::class, 'getDoViewPDF'])->name('deliveryorder.print');
    });
    Route::group(['middleware' => ['permission:task']], function() {
        Route::resource('tasks', App\Http\Controllers\TaskController::class);
        Route::resource('taskTransfers', App\Http\Controllers\TaskTransferController::class);
    });
    Route::group(['middleware' => ['permission:trip']], function() {
        Route::get('trips/{id}/tasks', [App\Http\Controllers\TripController::class, 'tasks'])->name('trips.tasks');
        Route::post('trips/{id}/tasks', [App\Http\Controllers\TripController::class, 'storeTask'])->name('trips.tasks.store');
        Route::post('trips/{id}/tasks/sequence', [App\Http\Controllers\TripController::class, 'saveTaskSequence'])->name('trips.tasks.sequence');
        Route::get('trips/{id}/report', [App\Http\Controllers\TripController::class, 'report'])->name('trips.report');
        Route::get('trips/{id}/report/pdf', [App\Http\Controllers\TripController::class, 'reportPdf'])->name('trips.report.pdf');
        Route::resource('trips', App\Http\Controllers\TripController::class);

    });
    Route::group(['middleware' => ['permission:inventorybalance']], function() {
        Route::get('/inventoryBalances', [App\Http\Controllers\InventoryBalanceController::class, 'index'])->name('inventoryBalances.index');
        Route::post('/inventoryBalances/stockin', [App\Http\Controllers\InventoryBalanceController::class, 'stockin'])->name('inventoryBalances.stockin');
        Route::get('/inventoryBalances/getstock/{lorry_id}/{product_id}', [App\Http\Controllers\InventoryBalanceController::class, 'getstock'])->name('inventoryBalances.getstock');
        Route::post('/inventoryBalances/stockout', [App\Http\Controllers\InventoryBalanceController::class, 'stockout'])->name('inventoryBalances.stockout');
    });
    Route::group(['middleware' => ['permission:inventorytransaction']], function() {
        Route::get('/inventoryTransactions', [App\Http\Controllers\InventoryTransactionController::class, 'index'])->name('inventoryTransactions.index');
    });
    Route::group(['middleware' => ['permission:inventorybalance']], function() {
    });
    Route::group(['middleware' => ['permission:inventorytransfer']], function() {
        Route::get('/inventoryTransfers', [App\Http\Controllers\InventoryTransferController::class, 'index'])->name('inventoryTransfers.index');
    });


    Route::group(['middleware' => ['permission:code']], function() {
        Route::post('codes/app-update', [App\Http\Controllers\CodeController::class, 'saveAppUpdate'])->name('codes.appUpdate');
        Route::resource('codes', App\Http\Controllers\CodeController::class);
    });

    Route::group(['middleware' => ['permission:code']], function() {
        Route::prefix('language')->group(function() {
            Route::get('/', [App\Http\Controllers\LanguageController::class, 'index'])->name('language.index');
            Route::post('/change', [App\Http\Controllers\LanguageController::class, 'changeLanguage'])->name('language.change');
            Route::post('/save', [App\Http\Controllers\LanguageController::class, 'saveTranslations'])->name('language.save');
            Route::post('/import', [App\Http\Controllers\LanguageController::class, 'importLanguage'])->name('language.import');
            Route::delete('/language/{id}', [App\Http\Controllers\LanguageController::class, 'deleteLanguage'])->name('language.delete');
            Route::post('/language/export', [App\Http\Controllers\LanguageController::class, 'exportTranslations'])->name('language.export');
            Route::post('/language/import/file', [App\Http\Controllers\LanguageController::class, 'importTranslations'])->name('language.import.file');
        });
    });
    
    Route::group(['middleware' => ['permission:code']], function() {
        Route::prefix('mobile_language')->group(function() {
            Route::get('/', [App\Http\Controllers\MobileLanguageController::class, 'index'])->name('mobile_language.index');
            Route::get('/edit/{id}', [App\Http\Controllers\MobileLanguageController::class, 'edit'])->name('mobile_language.edit');
            Route::post('/save', [App\Http\Controllers\MobileLanguageController::class, 'saveTranslations'])->name('mobile_language.save');
            Route::delete('/delete/{id}', [App\Http\Controllers\MobileLanguageController::class, 'deleteLanguage'])->name('mobile_language.destroy');
            Route::post('/import', [App\Http\Controllers\MobileLanguageController::class, 'importLanguage'])->name('mobile_language.import');

            Route::post('/export', [App\Http\Controllers\MobileLanguageController::class, 'exportTranslations'])->name('mobile_language.export');
            Route::post('/import-file', [App\Http\Controllers\MobileLanguageController::class, 'importTranslations'])->name('mobile_language.import.file');
        });
    });

    Route::get('/language/load', [App\Http\Controllers\LanguageController::class, 'loadTranslations'])->name('language.load');
    
    Route::group(['middleware' => ['permission:code']], function() {
        Route::resource('customer_group', App\Http\Controllers\CustomerGroupController::class);
    });
    Route::group(['middleware' => ['permission:code']], function() {
        Route::resource('commission_group', App\Http\Controllers\CommissionGroupController::class);
    });
    Route::group(['middleware' => ['permission:user']], function() {
        Route::resource('users', UserController::class);
    });
    Route::group(['middleware' => ['permission:userrole']], function() {
        Route::resource('userHasRoles', App\Http\Controllers\UserHasRoleController::class);
    });
    Route::group(['middleware' => ['permission:role']], function() {
        Route::resource('roles', App\Http\Controllers\RoleController::class);
    });
    Route::group(['middleware' => ['permission:rolepermission']], function() {
        Route::resource('roleHasPermissions', App\Http\Controllers\RoleHasPermissionController::class);
    });
    if( env('APP_ENV') == 'local'){
        Route::resource('permissions', App\Http\Controllers\PermissionController::class);
        // Route::resource('reportdetails', App\Http\Controllers\ReportdetailController::class);
    }
});

