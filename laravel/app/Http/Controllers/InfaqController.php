<?php

namespace App\Http\Controllers;

use App\Models\InfaqDana;
use App\Models\InfaqPengeluaran;
use App\Models\InfaqRekening;
use Illuminate\Http\Request;
use Carbon\Carbon;

class InfaqController extends Controller
{
    public function index(Request $request)
    {
        $rekenings   = InfaqRekening::active()->get();
        $totalMasuk  = InfaqDana::getTotalAll();
        $totalKeluar = InfaqPengeluaran::getTotalAll();
        $saldo       = $totalMasuk - $totalKeluar;

        // Ambil parameter filter
        $filter          = $request->input('filter', 'bulan_ini');
        $selectedTanggal = $request->input('tanggal');
        $selectedBulan   = $request->input('bulan');

        // Variabel periode
        $periodeMulai  = null;
        $periodeAkhir  = null;
        $periodeLabel  = '';

        try {
            // Tentukan periode berdasarkan filter
            if ($filter === 'hari') {
                $tanggal = $selectedTanggal ? Carbon::parse($selectedTanggal) : Carbon::today();
                $periodeMulai = $tanggal->copy()->startOfDay();
                $periodeAkhir = $tanggal->copy()->endOfDay();
                $periodeLabel = 'Hari ini, ' . $tanggal->translatedFormat('d F Y');
                $selectedTanggal = $tanggal->format('Y-m-d');
            } elseif ($filter === 'bulan') {
                $bulan = $selectedBulan ? Carbon::parse($selectedBulan . '-01') : Carbon::now();
                $periodeMulai = $bulan->copy()->startOfMonth();
                $periodeAkhir = $bulan->copy()->endOfMonth();
                $periodeLabel = $bulan->translatedFormat('F Y');
                $selectedBulan = $bulan->format('Y-m');
            } elseif ($filter === 'bulan_sebelumnya') {
                $bulan = Carbon::now()->subMonth();
                $periodeMulai = $bulan->copy()->startOfMonth();
                $periodeAkhir = $bulan->copy()->endOfMonth();
                $periodeLabel = $bulan->translatedFormat('F Y');
            } else {
                // Default: bulan_ini
                $filter = 'bulan_ini';
                $bulan = Carbon::now();
                $periodeMulai = $bulan->copy()->startOfMonth();
                $periodeAkhir = $bulan->copy()->endOfMonth();
                $periodeLabel = $bulan->translatedFormat('F Y');
            }
        } catch (\Exception $e) {
            // Fallback ke bulan_ini jika terjadi error parsing
            $filter = 'bulan_ini';
            $bulan = Carbon::now();
            $periodeMulai = $bulan->copy()->startOfMonth();
            $periodeAkhir = $bulan->copy()->endOfMonth();
            $periodeLabel = $bulan->translatedFormat('F Y');
        }

        // Hitung total periode
        $totalMasukPeriode  = InfaqDana::getTotalByDateRange($periodeMulai, $periodeAkhir);
        $totalKeluarPeriode = InfaqPengeluaran::getTotalByDateRange($periodeMulai, $periodeAkhir);
        $saldoPeriode       = $totalMasukPeriode - $totalKeluarPeriode;

        // Ambil laporan periode
        $laporanMasuk = InfaqDana::betweenTanggal($periodeMulai, $periodeAkhir)
                                  ->orderBy('tanggal', 'desc')
                                  ->get();

        $laporanKeluar = InfaqPengeluaran::betweenTanggal($periodeMulai, $periodeAkhir)
                                         ->orderBy('tanggal', 'desc')
                                         ->get();

        // Get WhatsApp URL
        $profil = \App\Models\ProfilMasjid::first();
        $waUrl  = $profil ? $profil->whatsapp_url : '#';

        return view('infaq.index', compact(
            'rekenings',
            'totalMasuk',
            'totalKeluar',
            'saldo',
            'totalMasukPeriode',
            'totalKeluarPeriode',
            'saldoPeriode',
            'laporanMasuk',
            'laporanKeluar',
            'filter',
            'selectedTanggal',
            'selectedBulan',
            'periodeLabel',
            'periodeMulai',
            'periodeAkhir',
            'waUrl'
        ));
    }
}
