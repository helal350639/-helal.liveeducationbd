<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EBook\EBookController;
use App\Http\Controllers\EBook\StudentPremiumController;
use App\Http\Controllers\EBook\EBookPackageController;

Route::middleware(['auth','lebd.role-access'])->prefix('admin/e-book/packages')->name('admin.ebook-packages.')->group(function () {
 Route::get('/',[EBookPackageController::class,'index'])->name('index');
 Route::get('/create',[EBookPackageController::class,'form'])->name('create');
 Route::post('/',[EBookPackageController::class,'save'])->name('store');
 Route::get('/{package}/edit',[EBookPackageController::class,'form'])->name('edit');
 Route::put('/{package}',[EBookPackageController::class,'save'])->name('update');
 Route::delete('/{package}',[EBookPackageController::class,'delete'])->name('delete');
});
Route::middleware(['auth','lebd.role-access'])->prefix('admin/e-book')->name('admin.ebook.')->group(function () {
 Route::get('/{kind}',[EBookController::class,'categories'])->name('categories');
 Route::post('/{kind}/categories',[EBookController::class,'storeCategory'])->name('categories.store');
 Route::put('/{kind}/categories/{category}',[EBookController::class,'updateCategory'])->name('categories.update');
 Route::delete('/{kind}/categories/{category}',[EBookController::class,'deleteCategory'])->name('categories.delete');
 Route::get('/{kind}/categories/{category}/full-book',[EBookController::class,'fullBook'])->name('full-book');
 Route::get('/{kind}/categories/{category}',[EBookController::class,'chapters'])->name('chapters');
 Route::post('/{kind}/categories/{category}/chapters',[EBookController::class,'storeChapter'])->name('chapters.store');
 Route::put('/{kind}/categories/{category}/chapters/{chapter}',[EBookController::class,'updateChapter'])->name('chapters.update');
 Route::delete('/{kind}/categories/{category}/chapters/{chapter}',[EBookController::class,'deleteChapter'])->name('chapters.delete');
 Route::get('/{kind}/chapters/{chapter}/edit',[EBookController::class,'editor'])->name('editor');
 Route::post('/{kind}/chapters/{chapter}/blocks',[EBookController::class,'addBlock'])->name('blocks.store');
 Route::put('/{kind}/chapters/{chapter}/blocks/{block}',[EBookController::class,'updateBlock'])->name('blocks.update');
 Route::delete('/{kind}/chapters/{chapter}/blocks/{block}',[EBookController::class,'deleteBlock'])->name('blocks.delete');
 Route::post('/{kind}/chapters/{chapter}/blocks/{block}/move',[EBookController::class,'moveBlock'])->name('blocks.move');
 Route::get('/{kind}/chapters/{chapter}/picker',[EBookController::class,'picker'])->name('picker');
 Route::post('/{kind}/chapters/{chapter}/attach',[EBookController::class,'attachQuestions'])->name('attach');
 Route::get('/{kind}/chapters/{chapter}/preview',[EBookController::class,'adminPreview'])->name('preview');
});

// STEP-62: exact static route BEFORE /e-books/{kind}. No other E-Book route removed.
Route::get('e-books/my-library', [\App\Http\Controllers\EBook\EBookPurchasedAccessController::class, 'index'])
 ->middleware('auth:student')->name('student.ebook.dashboard');

// Global catalogue must be registered before the dynamic /{kind} route.
Route::get('/e-books/premium-packages', [EBookPackageController::class, 'allCatalog'])
 ->name('student.ebook.all-packages');

Route::prefix('e-books')->name('student.ebook.')->group(function () {
 Route::get('/{kind}/{category}/packages',[EBookPackageController::class,'catalog'])->where('kind','department|non-department')->name('packages');
 Route::get('/{kind}',[StudentPremiumController::class,'categories'])->where('kind','department|non-department')->name('categories');
 Route::get('/{kind}/{category}/full-book',[StudentPremiumController::class,'fullBook'])->where('kind','department|non-department')->name('full-book');
 Route::get('/{kind}/{category}',[StudentPremiumController::class,'chapters'])->where('kind','department|non-department')->name('chapters');
 Route::get('/{kind}/{category}/{chapter}',[StudentPremiumController::class,'read'])->where('kind','department|non-department')->name('read');
});

// E-Book payment routes retained.
Route::post('e-books/{kind}/{category}/packages/{package}/pay',
 [\App\Http\Controllers\EBook\EBookReferralController::class,'startPreview'])
 ->middleware('auth:student')->where(['kind'=>'department|non-department','category'=>'[0-9]+','package'=>'[0-9]+'])
 ->name('lebd.ebook.payment.start');
foreach(['success','fail','cancel','ipn'] as $event){
 Route::post('payments/e-book/'.$event,[\App\Http\Controllers\EBook\EBookPaymentController::class,'callback'])
  ->defaults('event',$event)
  ->withoutMiddleware([
   \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
   \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
  ])
  ->name('lebd.ebook.payment.'.$event);
}
Route::get('e-books/{kind}/{category}/packages/{package}/referral-preview',
 [\App\Http\Controllers\EBook\EBookReferralController::class,'preview'])
 ->middleware('auth:student')->where(['kind'=>'department|non-department','category'=>'[0-9]+','package'=>'[0-9]+'])
 ->name('lebd.ebook.referral.preview');
Route::post('e-books/referral/confirm',
 [\App\Http\Controllers\EBook\EBookReferralController::class,'confirm'])
 ->middleware('auth:student')->name('lebd.ebook.referral.confirm');
Route::post('e-books/{kind}/{category}/packages/{package}/gateway-confirm',
 [\App\Http\Controllers\EBook\EBookPaymentController::class,'pay'])
 ->middleware('auth:student')->where(['kind'=>'department|non-department','category'=>'[0-9]+','package'=>'[0-9]+'])
 ->name('lebd.ebook.payment.gateway-confirm');
Route::post('e-books/payment-method/review',
 [\App\Http\Controllers\EBook\EBookReferralController::class,'review'])
 ->middleware('auth:student')->name('lebd.ebook.payment.review');

// LEBD-05 E-Book Admin Package Student Picker and Report — isolated from existing E-Book routes.
\Illuminate\Support\Facades\Route::middleware(['auth','lebd.role-access'])->prefix('admin/e-book/packages')->name('admin.ebook-packages.')->group(function(){
    \Illuminate\Support\Facades\Route::get('/{package}/students-add', [\App\Http\Controllers\EBook\EBookPackageStudentsController::class,'start'])->whereNumber('package')->name('students.add');
    \Illuminate\Support\Facades\Route::get('/{package}/student-report', [\App\Http\Controllers\EBook\EBookPackageStudentsController::class,'report'])->whereNumber('package')->name('students.report');
    \Illuminate\Support\Facades\Route::post('/{package}/student-report/{student}/remove-manual', [\App\Http\Controllers\EBook\EBookPackageStudentsController::class,'removeManual'])->whereNumber('package')->whereNumber('student')->name('students.manual.remove');
    \Illuminate\Support\Facades\Route::post('/{package}/student-report/{student}/remove-access', [\App\Http\Controllers\EBook\EBookPackageStudentsController::class,'removeAccess'])->whereNumber('package')->whereNumber('student')->name('students.access.remove');
});
// LEBD-05 V9: read-only, one-package referral landing; existing purchase routes unchanged.
\Illuminate\Support\Facades\Route::get('e-books/referral-package/{package}',
 [\App\Http\Controllers\EBook\EBookReferralPackageLandingController::class,'show'])
 ->whereNumber('package')->name('lebd.ebook.referral.package');
