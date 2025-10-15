<?php

use App\Http\Controllers\Admin\AdminBillsController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminServeItemController;
use App\Http\Controllers\Admin\AdminServeItemDetailController;
use App\Http\Controllers\Admin\AdminServeItemStockController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\Admin\AdminRoomController;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminBookingRoomsController;
use App\Http\Controllers\Admin\AdminExpenseController;
use App\Http\Controllers\Admin\AdminPackageController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminCustomerController;
use App\Http\Controllers\Admin\AdminEmployeeController;
use App\Http\Controllers\Admin\AdminIngredientController;
use App\Http\Controllers\Admin\AdminEmployeeSalaryController;
use App\Http\Controllers\Admin\AdminExpenseCategoryController;
use App\Http\Controllers\Admin\AdminExtraChargeController;
use App\Http\Controllers\Admin\AdminExtraOrderController;
use App\Http\Controllers\Admin\AdminExtraServiceController;
use App\Http\Controllers\Admin\AdminServiceController;
use App\Http\Controllers\Admin\AdminIngredientCategoryController;
use App\Http\Controllers\Admin\AdminIngredientDetailController;
use App\Http\Controllers\Admin\AdminRoomBookingController;
use App\Http\Controllers\Admin\AdminServeItemAdjustmentController;

Route::post('/admin', [AdminAuthController::class, 'signIn'])->name('admin.login');
Route::get('/admin', [AdminAuthController::class, 'login'])->name('admin.login');
Route::get('/admin', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth'])->group(function () {
    // role and permission
    // Route::resource('permissions', PermissionController::class);
    // Route::resource('roles', RoleController::class);
    // Route::get('roles/{roleId}/delete', [RoleController::class, 'destroy'])->name('roles.destroy');
    // Route::put('roles/{roleId}/give-permission', [RoleController::class, 'givePermissionToRole']);
    // Route::get('/roles/{roleId}/permissions', [RoleController::class, 'getRolePermissions']);

    // serve item category
    Route::resource('serve-item-categories',AdminCategoryController::class);
    Route::get('serve-item-categories-report',[AdminCategoryController::class,'categoryReport'])->name('category.report');

    // serve item
    Route::resource('serve-items',AdminServeItemController::class);
    Route::get('serve-item-report',[AdminServeItemController::class,'serveItemReport'])->name('serve.item.report');
    Route::get('/admin/serve-item/by-category/name', [AdminServeItemController::class, 'getByCategoryAndName']);
    Route::get('/admin/serve-item/by-category/code', [AdminServeItemController::class, 'getByCategoryAndCode']);
    Route::get('/admin/serve-item/by-category/name-code', [AdminServeItemController::class, 'getItemByCodeAndName']);
    // web
    Route::get('/admin/serve-item/category',[AdminServeItemController::class,'serveCreateCategory'])->name('admin.create.serve.item.category');
    Route::get('/admin/serve-item/view',[AdminServeItemController::class,'viewServeItem'])->name('admin.view.serve.item');
    Route::get('/admin/serve-item/create',[AdminServeItemController::class,'createServeItem'])->name('admin.create.serve.item');

    // serve item details
    Route::resource('serve-item-details',AdminServeItemDetailController::class);
    Route::get('serve-item-details-report',[AdminServeItemDetailController::class,'serveItemDetailsReport'])->name('serve.item.Details.report');
    // web
    Route::get('/admin/serve-item/added',[AdminServeItemDetailController::class,'addedServeItem'])->name('admin.added.serve.item');
    Route::get('/admin/serve-item/add',[AdminServeItemDetailController::class,'addServeItem'])->name('admin.add.serve.item');

    // serve item stock
    Route::resource('serve-item-stock',AdminServeItemStockController::class);
    Route::get('serve-item-stock-report',[AdminServeItemStockController::class,'serveItemStockReport'])->name('serve.item.stock.report');
    Route::get('/admin/serve-item/in-stock/name', [AdminServeItemStockController::class, 'getByCategoryAndName']);
    Route::get('/admin/serve-item/in-stock/code', [AdminServeItemStockController::class, 'getByCategoryAndCode']);
    // web
    Route::get('/admin/serve-item/stock',[AdminServeItemStockController::class,'viewStock'])->name('admin.view.stock');

    // serve item adjustment
    Route::resource('serve-item-adjustments',AdminServeItemAdjustmentController::class);
    Route::get('serve-item-adjustment-report',[AdminServeItemAdjustmentController::class,'serveItemAdjustmentReport'])->name('serve.item.adjustment.report');
    // web
    Route::get('/admin/view/serve-item/adjustment',[AdminServeItemAdjustmentController::class,'viewAdjustment'])->name('admin.view.adjustment');
    Route::get('/admin/serve-item/adjustment/create',[AdminServeItemAdjustmentController::class,'createServeItemAdjustment'])->name('admin.create.serve.item.adjustment');

    // ingredient-category
    Route::resource('ingredient-category',AdminIngredientCategoryController::class);
    // web
    Route::get('ingredient-categories-report',[AdminIngredientCategoryController::class,'categoryReport'])->name('ingredients.category.report');

    // ingredients
    Route::resource('ingredients',AdminIngredientController::class);
    Route::get('/admin/ingredients/by-category', [AdminIngredientController::class, 'getByCategory']);
    Route::get('ingredient-report',[AdminIngredientController::class,'ingredientsReport'])->name('ingredients.report');
    // web
    Route::get('/admin/ingredient/category',[AdminIngredientController::class,'ingredientCategoryCreate'])->name('admin.create.ingredient.category');
    Route::get('/admin/ingredient/view',[AdminIngredientController::class,'viewIngredients'])->name('admin.view.ingredients');
    Route::get('/admin/ingredient/create',[AdminIngredientController::class,'createIngredients'])->name('admin.create.ingredients');

    // ingredient-details
    Route::resource('ingredient-details',AdminIngredientDetailController::class);
    // web
    Route::get('/admin/ingredient-details/view',[AdminIngredientDetailController::class,'viewIngredientDetails'])->name('admin.view.ingredient-details');
    Route::get('/admin/ingredients/add',[AdminIngredientDetailController::class,'addIngredient'])->name('admin.add.ingredients');

    // customers
    Route::resource('customers',AdminCustomerController::class);
    Route::get('/admin/customer/search', [AdminCustomerController::class, 'searchCustomer']);
    Route::get('customer-report',[AdminCustomerController::class,'customerReport'])->name('customers.record');
    // web
    Route::get('/admin/customer/view',[AdminCustomerController::class,'customerView'])->name('admin.view.customer');
    Route::get('/admin/customer/create',[AdminCustomerController::class,'customerCreate'])->name('admin.create.customer');

    // rooms
    Route::resource('rooms',AdminRoomController::class);
    Route::get('/admin/room/search', [AdminRoomController::class, 'searchRoom']);
    Route::get('/active-rooms', [AdminRoomController::class, 'activeRooms']);
    Route::get('/admin/rooms/{room}', [AdminRoomController::class, 'show']);
    Route::get('rooms-report',[AdminRoomController::class,'roomsReport'])->name('rooms.record');
    Route::get('/admin/available-rooms', [AdminRoomController::class, 'getAvailableRooms'])->name('admin.available.rooms');
    Route::post('/room/image/{id}', [AdminRoomController::class, 'roomImage'])->name('room.image');
    // web
    Route::get('/admin/booking-rooms/view',[AdminRoomController::class,'roomsView'])->name('admin.view.rooms');
    Route::get('/admin/booking-rooms/create',[AdminRoomController::class,'roomCreate'])->name('admin.create.room');

    // employees
    Route::resource('employees',AdminEmployeeController::class);
    Route::get('employees-report',[AdminEmployeeController::class,'employeeReport'])->name('employees.record');
    // web
    Route::get('/admin/employee/view',[AdminEmployeeController::class,'employeeView'])->name('admin.view.employee');
    Route::get('/admin/employee/create',[AdminEmployeeController::class,'employeeCreate'])->name('admin.create.employee');

    // packages
    Route::resource('packages',AdminPackageController::class);
    Route::get('/admin/available-packages', [AdminPackageController::class, 'availablePackages']);
    Route::get('packages-report',[AdminPackageController::class,'packagesReport'])->name('packages.record');
    Route::post('/package/image/{id}', [AdminPackageController::class, 'packageImage'])->name('package.image');

    // web
    Route::get('/admin/booking-package/view',[AdminPackageController::class,'packageView'])->name('admin.view.package');
    Route::get('/admin/booking-package/create',[AdminPackageController::class,'bookingPackageCreate'])->name('admin.create.package');

    // extra service
    Route::resource('extra-services',AdminServiceController::class);
    Route::get('/admin/services/search', [AdminServiceController::class, 'search']);
    // Route::get('packages-report',[AdminPackageController::class,'packagesReport'])->name('packages.record');
    // Route::post('/package/image/{id}', [AdminPackageController::class, 'packageImage'])->name('package.image');

    // web
    Route::get('/admin/booking-extra-service/view',[AdminServiceController::class,'ExtraServiceView'])->name('admin.view.extra.service');
    Route::get('/admin/booking-extra-service/create',[AdminServiceController::class,'ExtraServiceCreate'])->name('admin.create.extra.service');

    // expenses categories
    Route::resource('expenses-categories',AdminExpenseCategoryController::class);
    Route::get('expenses-categories-report',[AdminExpenseCategoryController::class,'categoryReport'])->name('expenses.category.report');
    // web
    Route::get('/admin/expense-category/create',[AdminExpenseCategoryController::class,'expenseCategoryCreate'])->name('admin.expense.category');

    // expenses
    Route::resource('expenses',AdminExpenseController::class);
    Route::get('expenses-report',[AdminExpenseController::class,'expensesReport'])->name('expenses.record');
    // web
    Route::get('/admin/expenseCreate',[AdminExpenseController::class,'expenseCreate'])->name('admin.create.expense');
    Route::get('/admin/expense/view',[AdminExpenseController::class,'expenseView'])->name('admin.view.expense');

    // employee salary
    Route::resource('employee-salaries',AdminEmployeeSalaryController::class);
    Route::get('expense-salaries-report',[AdminEmployeeSalaryController::class,'expensesReport'])->name('expenses.record');
    Route::get('/admin/employee-salaries/check', [AdminEmployeeSalaryController::class, 'checkSalary'])->name('employee.salaries.check');
    Route::get('employee-salaries-report',[AdminEmployeeSalaryController::class,'employeeSalaryReport'])->name('employee.salary.record');
    // web
    Route::get('/admin/employee-salary/view',[AdminEmployeeSalaryController::class,'employeeSalaryView'])->name('admin.view.employee.salary');
    Route::get('/admin/employee-salary/create',[AdminEmployeeSalaryController::class,'employeeSalaryCreate'])->name('admin.create.employee.salary');

    // bookings
    Route::resource('bookings',AdminBookingController::class);
    Route::post('//admin/package/advance-payment', [AdminBookingController::class, 'advancePayment']);
    Route::get('bookings-report',[AdminBookingController::class,'roomsReport'])->name('booking.record');
    // web
    Route::get('/admin/booking/view',[AdminBookingController::class,'bookingView'])->name('admin.view.booking');
    Route::get('/admin/booking/create/package',[AdminBookingController::class,'bookingPackage'])->name('admin.create.booking.package');
    Route::get('/admin/booking/create/room',[AdminBookingController::class,'bookingRoom'])->name('admin.create.booking.room');

    // bookings-rooms
    Route::get('/admin/room-data/by-id', [AdminBookingRoomsController::class, 'getRoomUsers']);

    // room-bookings
    Route::resource('room-bookings', AdminRoomBookingController::class);
    Route::post('/room-booking/advance',[AdminRoomBookingController::class, 'advancePayment']);
    Route::get('/admin/booking/room/view',[AdminRoomBookingController::class,'bookingView'])->name('admin.view.booking.room');

    // extra orders
    Route::post('/admin/extra_orders', [AdminExtraOrderController::class, 'newOrder']);
    Route::post('/admin/update-extra-charge-quantity', [AdminExtraOrderController::class, 'changeQuantity']);
    Route::post('/admin/delete-extra-order', [AdminExtraOrderController::class, 'deleteOrder']);

    // extra charges
    Route::post('/admin/extra_charges', [AdminExtraChargeController::class, 'newCharge']);
    Route::post('/admin/delete-inquiry', [AdminExtraChargeController::class, 'deleteInquiry']);

    // extra service 
    Route::post('/admin/extra_service', [AdminExtraServiceController::class, 'newService']);
    Route::post('/admin/delete-service', [AdminExtraServiceController::class, 'deleteService']);

    //bills
    Route::get('/admin/bills',[AdminBillsController::class,'bills'])->name('admin.bills');
    Route::get('/admin/customer/bill/search', [AdminBillsController::class, 'searchCustomerBills']);
    Route::get('/admin/customer/bill/detail', [AdminBillsController::class, 'searchCustomerBillDetails']);

    // payment
    Route::resource('payments', AdminPaymentController::class);
    Route::post('/admin/bill/payment', [AdminPaymentController::class, 'newPayment']);
    //web
    Route::get('/admin/payment/create',[AdminPaymentController::class,'paymentCreate'])->name('admin.createPayment');
    Route::get('/admin/payment/view',[AdminPaymentController::class,'paymentView'])->name('admin.viewPayment');

});


