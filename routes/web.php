<?php

use Illuminate\Support\Facades\Route;

// INITIALIZE PATH CONTROLLER
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RilisController;
use App\Http\Controllers\Log\BerkasController;
use App\Http\Controllers\Setting\ProfilController;
use App\Http\Controllers\Setting\RolesController;
use App\Http\Controllers\Setting\PermissionsController;
use App\Http\Controllers\Setting\NotifikasiController;
use App\Http\Controllers\Pelayanan\Pasien\DaftarPasienController;
use App\Http\Controllers\Pelayanan\Pasien\PasienController;
use App\Http\Controllers\Pelayanan\Pasien\ResumeMedisController;
use App\Http\Controllers\Pelayanan\Penunjang\RISController;
use App\Http\Controllers\Display\BedController;
use App\Http\Controllers\Display\AntrianPoliController;
use App\Http\Controllers\Display\AntrianAdmisiController;
use App\Http\Controllers\EMR\EMRController;
use App\Http\Controllers\EMR\IGD\ModulMatrixController;
use App\Http\Controllers\EMR\Form\PrintPreviewController;
use App\Http\Controllers\Monitoring\MonitoringController;
use App\Http\Controllers\Klaim\Smart\SmartKlaimController;
use App\Http\Controllers\Klaim\Smart\SmartClaimMetadataController;
use App\Http\Controllers\Jasper\JasperController;
use App\Http\Controllers\Jasper\JasperReportsController;
use App\Modules\AiKlaim\Controllers\AiKlaimController;
use App\Http\Controllers\Display\RatingController;

//---------------------------------------------------------------------------------------------------------------------------------------------------------
//---------------------------------------------------------------------------------------------------------------------------------------------------------
// NEW SIRMED v3 WITH LIVEWIRE v4
use App\Livewire\Auth\Login;
use App\Livewire\Setting\Profil;
use App\Livewire\Setting\Notifikasi;
use App\Livewire\Setting\Capaian;
use App\Livewire\Setting\Roles as SettingRoles;
use App\Livewire\Setting\Permissions as SettingPermissions;
use App\Livewire\Display\AntrianPoli;
use App\Livewire\Display\Bed;
use App\Livewire\Display\Rating;
use App\Livewire\Monitoring\BerkasKlaim;
use App\Livewire\Monitoring\PengkajianAwal;
use App\Livewire\Monitoring\ResumeRawatInap;
use App\Livewire\Dashboard;
use App\Livewire\Monitoring;
use App\Livewire\EMR;
use App\Livewire\SmartClaim;
use App\Http\Controllers\Auth\LoginV3Controller;
use App\Http\Controllers\SystemHealthController;

// =====================================================
// SIRMED v3 - LIVEWIRE
// =====================================================
Route::prefix('v3')->group(function () { // PUBLIC

    Route::get('/', function () {
        return redirect()->route('v3.emr');
    });

    // Halaman login Livewire
    Route::get('/login', Login::class)->middleware('guest')->name('v3.login');

    // Proses autentikasi tetap melalui LoginV3Controller
    Route::post('/login', [LoginV3Controller::class, 'login'])->middleware('guest')->name('v3.login.process');
});
Route::middleware(['auth'])
    ->prefix('v3')
    ->group(function () {

        Route::get('/dashboard', Dashboard::class)->name('v3.dashboard');
        Route::get('/display/antrian/poli', AntrianPoli::class)->name('v3.display.antrian.poli');
        Route::get('/display/bed', Bed::class)->name('v3.display.bed');
        Route::get('/display/rating', Rating::class)->name('v3.display.rating');

        Route::get('/monitoring/berkas-klaim', BerkasKlaim::class)->name('v3.monitoring.berkasklaim');
        Route::get('/monitoring/pengkajian-awal',PengkajianAwal::class)->name('v3.monitoring.pengkajianawal');
        Route::get('/monitoring/pengkajian-awal/{kunjungan}/print',[PrintPreviewController::class, 'printPreview'])->name('v3.monitoring.pengkajianawal.print');
        Route::get('/monitoring/resume-rawat-inap', ResumeRawatInap::class)->name('v3.monitoring.resumeranap');

        Route::get('/profil', Profil::class)->name('v3.profil');
        Route::get('/capaian', Capaian::class)->name('v3.capaian');
        Route::get('/notifikasi', Notifikasi::class)->name('v3.notifikasi');
        Route::get('/notifikasi/klaim', [NotifikasiController::class, 'notifikasiKlaimV3'])->name('v3.notifikasi.klaim');
        Route::get('/setting/notifikasi', Notifikasi::class)->name('v3.setting.notifikasi');
        Route::get('/setting/notifikasi/data', [NotifikasiController::class, 'getData',])->name('v3.notifikasi.data');
        Route::get('/setting/notifikasi/data/{id}', [NotifikasiController::class, 'showDetail'])->name('v3.notifikasi.detail');
        Route::get('/setting/roles', SettingRoles::class)->name('v3.setting.roles');
        Route::get('/setting/permissions', SettingPermissions::class)->name('v3.setting.permissions');

        // EMR (MEDICAL RECORD)
        Route::get('/emr', EMR::class)->name('v3.emr');
        Route::get('/emr/{KUNJUNGAN}', [EMR::class, 'detailV3'])->where('KUNJUNGAN', '[^/]+')->name('v3.emr.detail');

        // SMART CLAIM
        Route::middleware(['permission:smart_claim|smart_claim_farmasi'])
            ->group(function () {
                // Index Smart Claim
                Route::get('/smartclaim', SmartClaim::class)->name('v3.smartclaim');
                // Metadata Kunjungan
                Route::get('/smartclaim/metadata-kunjungan/{kunjungan}', [SmartClaimMetadataController::class, 'metadataKunjungan'])->name('v3.smartclaim.metadata-kunjungan');
            });
        Route::middleware(['permission:smart_claim'])->group(function () {
            Route::get('/smartclaim/{KUNJUNGAN}', SmartClaim::class)->name('v3.smartclaim.detail');
        });
        Route::middleware(['permission:smart_claim_farmasi'])->group(function () {
            Route::get('/smartclaim/{KUNJUNGAN}/farmasi', SmartClaim::class)->name('v3.smartclaim.detail.farmasi');
        });

        // SYSTEM HELPER
        Route::get('/system/simgos-status', [
            SystemHealthController::class,
            'simgos',
        ])
            ->name('system.simgos-status');
    });
//---------------------------------------------------------------------------------------------------------------------------------------------------------
//---------------------------------------------------------------------------------------------------------------------------------------------------------

// STARTING CREATIONS
// Route::get('/new', function () {
//     return view('pages.v2.dashboard.index');
// });

//---------------------------------------------------------------------------------------------------------------------------------------------------------
// Jasper Function
Route::get('jasper/compile', [JasperController::class, 'compile']);
Route::get('jasper/report/{name}/{ext?}', [JasperController::class, 'report']);
Route::get('compile', [PasienController::class, 'compile'])->name('report.jrxml.compile');
Route::get('report', [PasienController::class, 'report'])->name('report.jrxml.build');
Route::get('view', [PasienController::class, 'view'])->name('report.jrxml.view');
Route::get('full', [PasienController::class, 'fullJasper'])->name('report.jrxml.full');
//---------------------------------------------------------------------------------------------------------------------------------------------------------

// NEW SIRMED VERSI 2
// Route::get('/', function () { return redirect()->route('v2.dashboard'); });
Route::get('/', function () { return redirect()->route('v3.emr'); });
Route::group(['prefix' => 'v2', 'as' => ''], function () { // SIRMED v.2
    // Route::get('/', function () { return redirect()->route('v2.dashboard'); });
    Route::get('/', function () { return redirect()->route('v3.emr'); });

    // Route::get('login', function () { return view('pages.v2.auth.login'); })->name('v2.login');
    Route::get('/login', function () { return redirect()->route('v3.login'); });
    // Route::get('login', [LoginController::class, 'showLoginForm'])->name('v2.login');

    // Route::fallback(function () {
    //     return response()->view('pages.errors.custom-404', [], 404);
    // });

});

Route::group(['middleware' => ['web', 'auth'], 'prefix' => 'v2', 'as' => ''], function () { // SIRMED v.2
    // PUBLIK
        // Route::get('dashboard', [DashboardController::class, 'indexV2'])->name('v2.dashboard');
        Route::get('dashboard', function () { return redirect()->route('v3.emr'); })->name('v2.dashboard');

    // DISPLAY
        // TT - BED
        Route::get('display/bed', [BedController::class, 'indexV2'])->name('v2.display.bed');
        // ANTRIAN POLI
        Route::get('display/antrian/poli', [AntrianPoliController::class, 'indexV2'])->name('v2.display.antrian.poli');
        // ANTRIAN POLI
        Route::get('display/antrian/admisi', [AntrianAdmisiController::class, 'indexV2'])->name('v2.display.antrian.admisi');
        // RATING
        Route::get('display/rating', function () { return redirect()->route('v3.display.rating'); })->name('v2.display.rating');
        // Route::get('display/rating', [RatingController::class, 'indexV2'])->name('v2.display.rating');
        // Route::get('display/rating/laporan/{bulan}', [RatingController::class, 'laporanV2'])->name('v2.display.rating.laporan');

    // SETTING - PROFIL
        Route::get('setting/profil', [ProfilController::class, 'indexV2'])->name('v2.profil');
        Route::get('setting/profil', function () { return redirect()->route('v3.profil'); })->name('v2.profil');
        Route::get('setting/roles', [RolesController::class, 'indexV2'])->name('v2.roles');
        Route::get('setting/permissions', [PermissionsController::class, 'indexV2'])->name('v2.permissions');
        Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('v2.notifikasi');

    // DIGITAL
        // MEDICAL RECORD
            // Route::get('emr', [EMRController::class, 'indexV2'])->name('v2.emr');
            Route::get('emr', function () { return redirect()->route('v3.emr'); })->name('v2.emr');
            Route::get('emr/{KUNJUNGAN}', [EMRController::class, 'detailV2'])->name('v2.emr.detail');

            // FORM PENGKAJIAN
            Route::get('erm/form/{form}/{kunjungan}', [EMRController::class, 'loadFormPengkajian'])->name('v2.emr.form');

            // FORM PENGKAJIAN SUB
            Route::get(
                'emr/form/{kunjungan}/form/{formKey}',
                [EMRController::class, 'loadSubFormPengkajian']
            )->name('v2.emr.form.sub.load');

        // MONITORING
        // Route::get('monitoring', [MonitoringController::class, 'indexV2'])->name('v2.monitoring');
        Route::get('monitoring', function () { return redirect()->route('v3.emr'); })->name('v2.monitoring');

        // SMART KLAIM
            // Route::get('klaim', [SmartKlaimController::class, 'indexV2'])->name('v2.smartclaim');
            Route::get('klaim', function () { return redirect()->route('v3.smartclaim'); })->name('v2.smartclaim');
            Route::get('klaim/{KUNJUNGAN}', [SmartKlaimController::class, 'showV2'])->name('v2.smartclaim.show');
            Route::get('klaim/{KUNJUNGAN}/farmasi', [SmartKlaimController::class, 'showV2Farmasi'])->name('v2.smartclaim.farmasi.show');

});

// AUTHENTICATION LARAVEL (AUTH UI BOOTSTRAP + SPATIE ROLES PERMISSIONS)
Route::get('/lupapassword', [LupaPasswordController::class, 'index'])->name('lupapassword.index');
Route::post('/lupapassword/update', [LupaPasswordController::class, 'update'])->name('lupapassword.update');

Auth::routes(['register' => false]); // Cannot Access /register
Route::group(['middleware' => ['web', 'auth']], function() {

    // Route::get('ai-klaim', [AiKlaimController::class, 'index']);
    // Route::post('ai-klaim/tanya', [AiKlaimController::class, 'tanya']);

    // DASHBOARD
    Route::get('/', function () { return redirect()->route('v2.dashboard'); });
    // Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Route::get('rilis', [RilisController::class, 'index'])->name('rilis.index');
    // Route::get('test', [DashboardController::class, 'test'])->name('test');
    Route::get('clearcache', [DashboardController::class, 'clearCache'])->name('clear.cache');
    // Route::get('dashboard', function () {
    //     return view('pages.dashboard.index');
    // })->name('dashboard');

    // DISPLAY
        // TT - BED
        // Route::get('display/bed', [BedController::class, 'index'])->name('display.bed.index');
        // ANTRIAN POLI
        // Route::get('display/antrian/poli', [AntrianPoliController::class, 'index'])->name('display.antrian.poli.index');
        // ANTRIAN POLI
        // Route::get('display/antrian/admisi', [AntrianAdmisiController::class, 'index'])->name('display.antrian.admisi.index');
        // FARMASI
        // Route::get('display', [DisplayFarmasiController::class, 'index'])->name('display.antrian.farmasi.display.index');
        // RATING
        // Route::get('display/rating', [RatingController::class, 'index'])->name('display.rating.index');
        // Route::get('display/rating/laporan/{bulan}', [RatingController::class, 'laporan'])->name('display.rating.laporan');

    // SETTING - PROFIL
    // Route::get('setting/profil', [ProfilController::class, 'index'])->name('profil');
    // Route::get('setting/roles', [RolesController::class, 'index'])->name('roles');
    // Route::get('setting/permissions', [PermissionsController::class, 'index'])->name('permissions');

    // PELAYANAN
        // KUNJUNGAN PASIEN
        // Route::get('/pelayanan/pasien', [DaftarPasienController::class, 'indexRj'])->name('pelayanan.pasien');
            //IDENTITAS PASIEN
            // Route::get('/pelayanan/pasien/identitas/{KUNJUNGAN}', [PasienController::class, 'indexIdentitas'])->name('pelayanan.pasien.identitas.index');
            //RESUME
            // Route::get('/pelayanan/pasien/resume/{KUNJUNGAN}', [ResumeMedisController::class, 'indexResume'])->name('pelayanan.pasien.resume.index');
            // Route::get('/pelayanan/pasien/resume/{KUNJUNGAN}/print', [ResumeMedisController::class, 'printResume'])->name('pelayanan.pasien.resume.print');
        // PENUNJANG MEDIS
            // RIS - RADIOLOGI
            // Route::get('pelayanan/ris', [RISController::class, 'indexRIS'])->name('pelayanan.ris.index');

    // EMR
    // Route::get('emr', [EMRController::class, 'index'])->name('emr.index');
    // Route::get('emr/{KUNJUNGAN}', [EMRController::class, 'detail'])->name('emr.detail');
        // IGD
            // FORM MATRIX
            // Route::get('rme/igd/matrix', [ModulMatrixController::class, 'index'])->name('rme.igd.matrix.index');

    // DIGITAL
        // MONITORING
        // Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        // SMART KLAIM
            // RAWAT JALAN
            // Route::get('klaim', [SmartKlaimController::class, 'index'])->name('klaim.index');
            // Route::get('klaim/{KUNJUNGAN}', [SmartKlaimController::class, 'show'])->name('klaim.show');
            // Route::get('klaim/farmasi/{KUNJUNGAN}', [SmartKlaimController::class, 'showFarmasi'])->name('klaim.farmasi.show');

    // LOG
        // BERKAS
            // Route::get('log/berkas', [BerkasController::class, 'index'])->name('log.berkas.index');
});

Route::fallback(function () {
    return response()->view('pages.v2.errors.custom-404', [], 404);
});
