import React, { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import axios from 'axios';
import {
    ArrowLeft,
    ArrowRight,
    Bookmark,
    Calendar,
    Camera,
    CheckCircle2,
    Clock,
    Compass,
    ExternalLink,
    Film,
    Heart,
    MapPin,
    MessageSquare,
    Sparkles,
    Star,
    Users,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Textarea } from '@/components/ui/textarea';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

interface ReviewItem {
    id: number;
    rating: number;
    comment: string;
    customer_name: string;
    service_type: string;
    date_label: string;
}

interface TrackedProject {
    project_code: string;
    title: string;
    service_type: string;
    customer_name: string;
    event_date: string;
    location: string;
    status: 'menunggu' | 'proses_editing' | 'revisi' | 'selesai' | 'dikirim';
    payment_status: 'belum_bayar' | 'dp' | 'lunas';
    paid_amount: number;
    remaining_balance: number;
    preview_gdrive_url: string | null;
    final_gdrive_url: string | null;
}

interface WelcomeProps {
    reviews: ReviewItem[];
    reviewStats: {
        average: string;
        count: number;
    };
}

const PACKAGES = [
    {
        id: 'wedding-gold',
        badge: 'TERLARIS',
        title: 'Wedding Gold',
        specs: '2 foto · 2 video · album 20 hlm',
        price: 'Rp9,2 jt',
        category: 'Wedding',
        bgTone: 'bg-[#DDD5C7]',
    },
    {
        id: 'wedding-silver',
        badge: null,
        title: 'Wedding Silver',
        specs: '1 foto · 1 video · highlight 2 mnt',
        price: 'Rp6,5 jt',
        category: 'Wedding',
        bgTone: 'bg-[#CDD0C3]',
    },
    {
        id: 'lamaran-intimate',
        badge: 'BARU',
        title: 'Lamaran Intimate',
        specs: '1 foto · 1 video · 4 jam',
        price: 'Rp3,5 jt',
        category: 'Lamaran',
        bgTone: 'bg-[#E2D1C5]',
    },
    {
        id: 'dokumentasi-tour',
        badge: null,
        title: 'Dokumentasi Tour',
        specs: 'Ikut rombongan · per hari',
        price: 'Rp1,8 jt/hari',
        category: 'Tour',
        bgTone: 'bg-[#C8C9BE]',
    },
];

const SERVICES = [
    {
        title: 'WEDDING',
        description: 'Akad, resepsi, dan momen keluarga yang sering terlewat.',
        bgTone: 'bg-[#DDD5C7]',
        icon: Heart,
        filterValue: 'Wedding',
    },
    {
        title: 'EVENT',
        description: 'Seminar, gathering kantor, pentas sekolah, acara kampung.',
        bgTone: 'bg-[#C7CABD]',
        icon: Users,
        filterValue: 'Event',
    },
    {
        title: 'TOUR',
        description: 'Ikut rombongan dari berangkat sampai pulang, termasuk drone.',
        bgTone: 'bg-[#B5BCA6]',
        icon: Compass,
        filterValue: 'Tour',
    },
    {
        title: 'PREWEDDING',
        description: 'Outdoor atau studio, konsep dibahas dulu bareng kamu.',
        bgTone: 'bg-[#D3C8BC]',
        icon: Camera,
        filterValue: 'Prewedding',
    },
];

const FALLBACK_REVIEWS: ReviewItem[] = [
    {
        id: 101,
        rating: 5,
        comment: 'Tim datang sebelum subuh, padahal akadnya jam 7. Videonya bikin ibu saya nangis lagi.',
        customer_name: 'Sinta',
        service_type: 'Wedding',
        date_label: 'Nov 2026',
    },
    {
        id: 102,
        rating: 5,
        comment: 'Enak bisa lihat progresnya sendiri, nggak perlu chat tanya terus. Link Drive langsung muncul di halaman pesanan.',
        customer_name: 'Ayu',
        service_type: 'Prewedding',
        date_label: 'Nov 2026',
    },
    {
        id: 103,
        rating: 5,
        comment: 'Hasil drone di Dieng bagus banget. Cuma revisi pertama agak lama, tapi dikabari jelas.',
        customer_name: 'Pak Hartono',
        service_type: 'Tour',
        date_label: 'Okt 2026',
    },
];

const STATUS_STEPS = [
    { key: 'menunggu', label: 'Menunggu' },
    { key: 'proses_editing', label: 'Proses Editing' },
    { key: 'revisi', label: 'Revisi' },
    { key: 'selesai', label: 'Selesai' },
    { key: 'dikirim', label: 'Dikirim' },
];

export default function Welcome({ reviews = [], reviewStats }: WelcomeProps) {
    const { auth } = usePage<{ auth: { user: { name: string; role: string } | null } }>().props;

    // State filter layanan
    const [activeCategory, setActiveCategory] = useState<string>('Semua');

    // State Live Tracking Kode Booking
    const [bookingCode, setBookingCode] = useState('');
    const [trackingLoading, setTrackingLoading] = useState(false);
    const [trackingError, setTrackingError] = useState<string | null>(null);
    const [trackedProject, setTrackedProject] = useState<TrackedProject | null>(null);
    const [trackModalOpen, setTrackModalOpen] = useState(false);

    // State Modal Cek Tanggal / Booking (Masuk ke tabel Leads CRM)
    const [inquiryModalOpen, setInquiryModalOpen] = useState(false);
    const [inquirySent, setInquirySent] = useState(false);

    const inquiryForm = useForm({
        name: '',
        whatsapp: '',
        service_type: 'Wedding',
        event_date: '',
        location: '',
        notes: '',
    });

    // Gabungkan review dari database dengan fallback jika data DB masih sedikit
    const displayReviews =
        reviews.length >= 3
            ? reviews.slice(0, 3)
            : [...reviews, ...FALLBACK_REVIEWS].slice(0, 3);

    const handleTrackSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!bookingCode.trim()) return;

        setTrackingLoading(true);
        setTrackingError(null);
        setTrackedProject(null);

        try {
            const response = await axios.post('/track-project', { code: bookingCode });
            if (response.data.found) {
                setTrackedProject(response.data.project);
                setTrackModalOpen(true);
            }
        } catch (err: any) {
            setTrackingError(
                err?.response?.data?.message || 'Kode booking tidak ditemukan. Coba periksa kembali.'
            );
            setTrackModalOpen(true);
        } finally {
            setTrackingLoading(false);
        }
    };

    const openInquiryWithPreset = (serviceName = 'Wedding', packageTitle?: string) => {
        setInquirySent(false);
        inquiryForm.setData({
            ...inquiryForm.data,
            service_type: serviceName,
            notes: packageTitle ? `Tertarik dengan paket: ${packageTitle}` : '',
        });
        setInquiryModalOpen(true);
    };

    const handleInquirySubmit = (e: React.FormEvent) => {
        e.preventDefault();
        inquiryForm.post('/inquiries', {
            preserveScroll: true,
            onSuccess: () => {
                setInquirySent(true);
                inquiryForm.reset();
            },
        });
    };

    const formatRupiah = (amount: number) =>
        new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(amount);

    return (
        <>
            <Head title="Atria Visual — Foto & Video untuk Hari yang Cuma Sekali" />

            <div
                className="min-h-screen bg-[#FAF8F5] text-[#18181B] antialiased selection:bg-[#18181B] selection:text-[#FAF8F5]"
                style={{ fontFamily: "'Plus Jakarta Sans', sans-serif" }}
            >
                {/* ================= NAVBAR ================= */}
                <header className="sticky top-0 z-40 border-b border-[#EAE5DC]/80 bg-[#FAF8F5]/90 backdrop-blur-md">
                    <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                        {/* Brand Logo */}
                        <Link href="/" className="flex items-center gap-2.5">
                            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#18181B] text-white">
                                <span className="ml-0.5 h-0 w-0 border-y-[5px] border-l-[8px] border-y-transparent border-l-white" />
                            </span>
                            <div className="leading-none">
                                <span className="block text-[11px] font-extrabold tracking-[0.14em] text-[#18181B]">
                                    ATRIA
                                </span>
                                <span className="block text-[11px] font-extrabold tracking-[0.14em] text-[#18181B]">
                                    VISUAL
                                </span>
                            </div>
                        </Link>

                        {/* Center Menu */}
                        <nav className="hidden items-center gap-8 text-[11px] font-bold tracking-[0.12em] text-[#57544D] md:flex">
                            <a href="#layanan" className="transition hover:text-[#18181B]">
                                LAYANAN
                            </a>
                            <a href="#paket" className="transition hover:text-[#18181B]">
                                PAKET
                            </a>
                            <a href="#ulasan" className="transition hover:text-[#18181B]">
                                ULASAN
                            </a>
                            <button
                                type="button"
                                onClick={() => setTrackModalOpen(true)}
                                className="transition hover:text-[#18181B]"
                            >
                                CEK PESANAN
                            </button>
                        </nav>

                        {/* Right Action Buttons */}
                        <div className="flex items-center gap-2.5">
                            {auth?.user ? (
                                <Link href="/dashboard">
                                    <Button
                                        variant="outline"
                                        className="h-9 rounded-full border-[#D6D0C4] bg-white px-4 text-xs font-semibold text-[#18181B] hover:bg-[#EFECE6]"
                                    >
                                        Dashboard ({auth.user.role})
                                    </Button>
                                </Link>
                            ) : (
                                <Link href="/login">
                                    <Button
                                        variant="outline"
                                        className="h-9 rounded-full border-[#D6D0C4] bg-white px-4 text-xs font-semibold text-[#18181B] hover:bg-[#EFECE6]"
                                    >
                                        Masuk
                                    </Button>
                                </Link>
                            )}

                            <Button
                                onClick={() => openInquiryWithPreset('Wedding')}
                                className="h-9 rounded-full bg-[#18181B] px-4 text-xs font-semibold text-white hover:bg-[#2E2E32]"
                            >
                                Cek tanggal
                            </Button>
                        </div>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl space-y-20 px-4 pt-6 pb-20 sm:px-6">
                    {/* ================= HERO SECTION ================= */}
                    <section className="rounded-[28px] bg-[#EFECE6] p-6 sm:p-10 lg:p-12">
                        <div className="grid items-center gap-10 lg:grid-cols-12">
                            {/* Left Column */}
                            <div className="space-y-6 lg:col-span-6">
                                <h1
                                    className="text-4xl leading-[0.98] font-extrabold tracking-tight text-[#18181B] uppercase sm:text-5xl lg:text-[54px]"
                                    style={{ fontFamily: "'Space Grotesk', sans-serif" }}
                                >
                                    FOTO &amp; VIDEO UNTUK HARI YANG CUMA SEKALI
                                </h1>

                                <p className="max-w-md text-sm leading-relaxed text-[#5C5850] sm:text-[15px]">
                                    Dokumentasi wedding, event, dan tour dari Solo. Setelah booking,
                                    kamu bisa pantau sendiri progres editing sampai link hasilnya keluar.
                                </p>

                                {/* Tracking Input Box */}
                                <form
                                    onSubmit={handleTrackSubmit}
                                    className="flex max-w-md items-center rounded-full border border-[#DFD9CE] bg-white p-1.5 pl-4 shadow-xs transition focus-within:border-[#18181B]"
                                >
                                    <input
                                        type="text"
                                        value={bookingCode}
                                        onChange={(e) => setBookingCode(e.target.value)}
                                        placeholder="Punya kode booking? Contoh: AVMS-2026-001"
                                        className="w-full bg-transparent text-xs text-[#18181B] placeholder:text-[#969187] focus:outline-none sm:text-sm"
                                    />
                                    <button
                                        type="submit"
                                        disabled={trackingLoading}
                                        aria-label="Cek kode booking"
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#18181B] text-white transition hover:bg-[#323236] disabled:opacity-50"
                                    >
                                        <ArrowRight className="h-4 w-4" />
                                    </button>
                                </form>

                                {/* Service Chips */}
                                <div className="space-y-2.5">
                                    <span className="block text-xs font-medium text-[#6F6B62]">
                                        Layanan:
                                    </span>
                                    <div className="flex flex-wrap gap-2">
                                        {['Wedding', 'Lamaran', 'Prewedding', 'Event', 'Tour'].map(
                                            (item) => (
                                                <button
                                                    key={item}
                                                    type="button"
                                                    onClick={() => {
                                                        setActiveCategory(item);
                                                        document
                                                            .getElementById('paket')
                                                            ?.scrollIntoView({ behavior: 'smooth' });
                                                    }}
                                                    className={`rounded-full border px-3.5 py-1.5 text-xs font-medium transition ${
                                                        activeCategory === item
                                                            ? 'border-[#18181B] bg-[#18181B] text-white'
                                                            : 'border-[#E2DDD2] bg-white text-[#2E2C27] hover:border-[#18181B]'
                                                    }`}
                                                >
                                                    {item}
                                                </button>
                                            )
                                        )}
                                    </div>
                                </div>

                                {/* Rating Pill Card */}
                                <div className="inline-flex items-center gap-3.5 rounded-2xl border border-[#E5DFD5] bg-white px-4 py-2.5 shadow-2xs">
                                    <div className="flex -space-x-2">
                                        <span className="h-7 w-7 rounded-full border-2 border-white bg-[#D7CEC0]" />
                                        <span className="h-7 w-7 rounded-full border-2 border-white bg-[#B6BCA8]" />
                                        <span className="h-7 w-7 rounded-full border-2 border-white bg-[#D2B9A8]" />
                                        <span className="flex h-7 w-7 items-center justify-center rounded-full border-2 border-white bg-[#18181B] text-[9px] font-bold text-white">
                                            +{reviewStats?.count ?? 84}
                                        </span>
                                    </div>
                                    <div>
                                        <div className="flex items-center gap-1.5">
                                            <span className="text-sm font-extrabold text-[#18181B]">
                                                {reviewStats?.average ?? '4,9'}
                                            </span>
                                            <div className="flex text-[#18181B]">
                                                {[...Array(5)].map((_, idx) => (
                                                    <Star
                                                        key={idx}
                                                        className="h-3 w-3 fill-current"
                                                    />
                                                ))}
                                            </div>
                                        </div>
                                        <p className="text-[11px] text-[#7A756C]">
                                            dari {reviewStats?.count ?? 84} ulasan klien
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {/* Right Column Visual Showcase */}
                            <div className="relative lg:col-span-6">
                                <div className="relative h-[380px] w-full overflow-hidden rounded-2xl bg-[#D4CCC0] sm:h-[430px]">
                                    {/* Subtle studio backdrop texture */}
                                    <div className="flex h-full w-full flex-col items-center justify-center p-6 text-center">
                                        <Film className="mb-2 h-10 w-10 text-[#9B9284]/60" />
                                        <span className="text-xs font-medium text-[#7D7568]">
                                            Atria Visual Production Showcase
                                        </span>
                                    </div>

                                    {/* Top Right Circular Studio Stamp */}
                                    <div className="absolute top-4 right-4 flex h-20 w-20 items-center justify-center rounded-full border border-[#E5DFD5] bg-white/95 shadow-sm">
                                        <div className="text-center leading-tight">
                                            <span className="block text-[7px] font-extrabold tracking-widest text-[#18181B]">
                                                ATRIA VISUAL
                                            </span>
                                            <span className="mx-auto my-1 flex h-6 w-6 items-center justify-center rounded-full bg-[#18181B] text-white">
                                                <Camera className="h-3 w-3" />
                                            </span>
                                            <span className="block text-[7px] font-bold tracking-widest text-[#6F6B62]">
                                                SURAKARTA
                                            </span>
                                        </div>
                                    </div>

                                    {/* Bottom Left Photo Caption */}
                                    <div className="absolute bottom-4 left-4 hidden rounded-full bg-white/85 px-3 py-1 text-[10px] font-medium text-[#57544D] backdrop-blur-xs sm:block">
                                        Foto utama yang menampilkan momen akad &amp; resepsi
                                    </div>

                                    {/* Bottom Right Floating Value Cards */}
                                    <div className="absolute right-4 bottom-4 left-4 space-y-2 sm:left-auto sm:w-64">
                                        <div className="flex items-center gap-3 rounded-xl border border-[#EAE5DC] bg-white/95 p-2.5 shadow-xs backdrop-blur-xs">
                                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#F4F1EA] text-[#18181B]">
                                                <Calendar className="h-3.5 w-3.5" />
                                            </span>
                                            <div className="leading-tight">
                                                <p className="text-xs font-bold text-[#18181B]">
                                                    Tanggal dikunci
                                                </p>
                                                <p className="text-[10px] text-[#7A756C]">
                                                    Jadwal anti bentrok
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-3 rounded-xl border border-[#EAE5DC] bg-white/95 p-2.5 shadow-xs backdrop-blur-xs">
                                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#F4F1EA] text-[#18181B]">
                                                <Clock className="h-3.5 w-3.5" />
                                            </span>
                                            <div className="leading-tight">
                                                <p className="text-xs font-bold text-[#18181B]">
                                                    Progres terpantau
                                                </p>
                                                <p className="text-[10px] text-[#7A756C]">
                                                    Dari editing sampai dikirim
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-3 rounded-xl border border-[#EAE5DC] bg-white/95 p-2.5 shadow-xs backdrop-blur-xs">
                                            <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#F4F1EA] text-[#18181B]">
                                                <CheckCircle2 className="h-3.5 w-3.5" />
                                            </span>
                                            <div className="leading-tight">
                                                <p className="text-xs font-bold text-[#18181B]">
                                                    Revisi tanpa bolak-balik
                                                </p>
                                                <p className="text-[10px] text-[#7A756C]">
                                                    Catatan langsung masuk
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    {/* ================= PAKET YANG SERING DIPESAN ================= */}
                    <section id="paket" className="space-y-6">
                        <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div>
                                <h2
                                    className="text-xl font-extrabold tracking-tight text-[#18181B] uppercase sm:text-2xl"
                                    style={{ fontFamily: "'Space Grotesk', sans-serif" }}
                                >
                                    PAKET YANG SERING DIPESAN
                                </h2>
                                <p className="mt-1 text-xs text-[#6F6B62] sm:text-sm">
                                    Harga bisa disesuaikan dengan durasi dan jumlah crew.
                                </p>
                            </div>

                            <div className="flex items-center gap-2">
                                {activeCategory !== 'Semua' && (
                                    <button
                                        type="button"
                                        onClick={() => setActiveCategory('Semua')}
                                        className="mr-2 text-xs font-semibold text-[#57544D] underline"
                                    >
                                        Reset filter ({activeCategory})
                                    </button>
                                )}
                                <button
                                    type="button"
                                    aria-label="Paket sebelumnya"
                                    className="flex h-9 w-9 items-center justify-center rounded-full border border-[#DCD6CA] bg-white text-[#18181B] transition hover:bg-[#EFECE6]"
                                >
                                    <ArrowLeft className="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    aria-label="Paket berikutnya"
                                    className="flex h-9 w-9 items-center justify-center rounded-full bg-[#18181B] text-white transition hover:bg-[#323236]"
                                >
                                    <ArrowRight className="h-4 w-4" />
                                </button>
                            </div>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {PACKAGES.filter(
                                (pkg) =>
                                    activeCategory === 'Semua' || pkg.category === activeCategory
                            ).map((pkg) => (
                                <div
                                    key={pkg.id}
                                    className="group flex flex-col justify-between rounded-2xl border border-[#E6E0D6] bg-white p-3.5 transition hover:-translate-y-0.5 hover:shadow-md"
                                >
                                    <div>
                                        <div
                                            className={`relative h-44 w-full rounded-xl ${pkg.bgTone} p-3`}
                                        >
                                            {pkg.badge && (
                                                <Badge className="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-[#18181B] shadow-2xs hover:bg-white">
                                                    {pkg.badge}
                                                </Badge>
                                            )}
                                        </div>

                                        <div className="mt-3.5 px-1">
                                            <h3 className="text-sm font-bold text-[#18181B]">
                                                {pkg.title}
                                            </h3>
                                            <p className="mt-0.5 text-xs text-[#7A756C]">
                                                {pkg.specs}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="mt-4 flex items-center justify-between border-t border-[#F2EFE9] px-1 pt-3">
                                        <span className="text-sm font-extrabold text-[#18181B]">
                                            {pkg.price}
                                        </span>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                openInquiryWithPreset(pkg.category, pkg.title)
                                            }
                                            title="Tanya & Cek Tanggal Paket Ini"
                                            className="flex h-8 w-8 items-center justify-center rounded-full border border-[#E2DDD2] text-[#18181B] transition group-hover:bg-[#18181B] group-hover:text-white"
                                        >
                                            <Bookmark className="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* ================= YANG KAMI KERJAKAN ================= */}
                    <section id="layanan" className="space-y-6">
                        <div>
                            <h2
                                className="text-xl font-extrabold tracking-tight text-[#18181B] uppercase sm:text-2xl"
                                style={{ fontFamily: "'Space Grotesk', sans-serif" }}
                            >
                                YANG KAMI KERJAKAN
                            </h2>
                            <p className="mt-1 text-xs text-[#6F6B62] sm:text-sm">
                                Satu tim dari hari H sampai file terakhir terkirim.
                            </p>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {SERVICES.map((service) => {
                                const IconComponent = service.icon;
                                return (
                                    <div
                                        key={service.title}
                                        className="overflow-hidden rounded-2xl border border-[#E6E0D6] bg-white transition hover:shadow-sm"
                                    >
                                        <div className={`h-36 w-full ${service.bgTone}`} />

                                        <div className="relative px-4 pb-5">
                                            {/* Floating Category Icon */}
                                            <div className="-mt-5 mb-3 flex h-9 w-9 items-center justify-center rounded-xl border border-[#E6E0D6] bg-white text-[#18181B] shadow-2xs">
                                                <IconComponent className="h-4 w-4" />
                                            </div>

                                            <h3 className="text-xs font-extrabold tracking-wider text-[#18181B] uppercase">
                                                {service.title}
                                            </h3>
                                            <p className="mt-1.5 text-xs leading-relaxed text-[#6F6B62]">
                                                {service.description}
                                            </p>

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    openInquiryWithPreset(service.filterValue)
                                                }
                                                className="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#18181B] hover:underline"
                                            >
                                                Lihat paket <ArrowRight className="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </section>

                    {/* ================= KATA KLIEN (TERHUBUNG KE DB REVIEWS) ================= */}
                    <section id="ulasan" className="space-y-6">
                        <div className="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                            <h2
                                className="text-xl font-extrabold tracking-tight text-[#18181B] uppercase sm:text-2xl"
                                style={{ fontFamily: "'Space Grotesk', sans-serif" }}
                            >
                                KATA KLIEN
                            </h2>
                            <span className="text-xs text-[#7A756C]">
                                Ditulis klien lewat portal setelah proyek selesai
                            </span>
                        </div>

                        <div className="grid gap-5 md:grid-cols-3">
                            {displayReviews.map((review) => (
                                <div
                                    key={review.id}
                                    className="flex flex-col justify-between rounded-2xl border border-[#E6E0D6] bg-white p-6"
                                >
                                    <div className="space-y-3">
                                        <div className="flex gap-1 text-[#18181B]">
                                            {[...Array(review.rating)].map((_, i) => (
                                                <Star key={i} className="h-3.5 w-3.5 fill-current" />
                                            ))}
                                        </div>
                                        <p className="text-xs leading-relaxed text-[#2E2C27] sm:text-sm">
                                            &ldquo;{review.comment}&rdquo;
                                        </p>
                                    </div>

                                    <div className="mt-5 border-t border-[#F2EFE9] pt-3 text-xs font-semibold text-[#6F6B62]">
                                        {review.customer_name} &middot; {review.service_type},{' '}
                                        {review.date_label}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* ================= CTA BANNER ================= */}
                    <section className="flex flex-col items-start justify-between gap-4 rounded-2xl bg-[#EFECE6] p-6 sm:flex-row sm:items-center sm:px-8">
                        <div className="flex items-center gap-4">
                            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#E2DDD2] bg-white text-[#18181B]">
                                <Calendar className="h-5 w-5" />
                            </div>
                            <div>
                                <h3 className="text-sm font-bold text-[#18181B] sm:text-base">
                                    Tanggalmu masih kosong?
                                </h3>
                                <p className="text-xs text-[#6F6B62]">
                                    Isi tanggal dan lokasi acara, admin cek jadwal dulu.
                                </p>
                            </div>
                        </div>

                        <Button
                            onClick={() => openInquiryWithPreset('Wedding')}
                            className="rounded-full bg-[#18181B] px-6 text-xs font-semibold text-white hover:bg-[#323236]"
                        >
                            Chat WhatsApp
                        </Button>
                    </section>
                </main>

                {/* ================= FOOTER ================= */}
                <footer className="border-t border-[#E6E0D6] bg-[#FAF8F5] pt-14 pb-10">
                    <div className="mx-auto max-w-6xl px-4 sm:px-6">
                        <div className="grid gap-10 sm:grid-cols-2 lg:grid-cols-12">
                            <div className="space-y-3 lg:col-span-5">
                                <div className="flex items-center gap-2.5">
                                    <span className="flex h-7 w-7 items-center justify-center rounded-full bg-[#18181B] text-white">
                                        <span className="ml-0.5 h-0 w-0 border-y-[4px] border-l-[7px] border-y-transparent border-l-white" />
                                    </span>
                                    <span className="text-xs font-extrabold tracking-[0.14em] text-[#18181B]">
                                        ATRIA VISUAL
                                    </span>
                                </div>
                                <p className="max-w-xs text-xs leading-relaxed text-[#6F6B62]">
                                    Jasa dokumentasi foto dan video untuk wedding, event, dan tour.
                                    Berbasis di Surakarta.
                                </p>
                            </div>

                            <div className="space-y-2.5 lg:col-span-2">
                                <h4 className="text-xs font-bold text-[#18181B]">Layanan</h4>
                                <ul className="space-y-1.5 text-xs text-[#6F6B62]">
                                    <li>
                                        <a href="#layanan" className="hover:text-[#18181B]">
                                            Wedding
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#layanan" className="hover:text-[#18181B]">
                                            Event
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#layanan" className="hover:text-[#18181B]">
                                            Tour
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#layanan" className="hover:text-[#18181B]">
                                            Prewedding
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <div className="space-y-2.5 lg:col-span-2">
                                <h4 className="text-xs font-bold text-[#18181B]">Untuk klien</h4>
                                <ul className="space-y-1.5 text-xs text-[#6F6B62]">
                                    <li>
                                        <button
                                            type="button"
                                            onClick={() => setTrackModalOpen(true)}
                                            className="hover:text-[#18181B]"
                                        >
                                            Cek pesanan
                                        </button>
                                    </li>
                                    <li>
                                        <Link href="/login" className="hover:text-[#18181B]">
                                            Masuk portal
                                        </Link>
                                    </li>
                                    <li>
                                        <a href="#ulasan" className="hover:text-[#18181B]">
                                            Ulasan
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <div className="space-y-2.5 lg:col-span-3">
                                <h4 className="text-xs font-bold text-[#18181B]">Kontak</h4>
                                <ul className="space-y-1.5 text-xs text-[#6F6B62]">
                                    <li>
                                        <a
                                            href="https://wa.me/6281234567890"
                                            target="_blank"
                                            rel="noreferrer"
                                            className="hover:text-[#18181B]"
                                        >
                                            WhatsApp (0812-3456-7890)
                                        </a>
                                    </li>
                                    <li>Instagram (@atriavisual.id)</li>
                                    <li>Surakarta, Jawa Tengah</li>
                                </ul>
                            </div>
                        </div>

                        <div className="mt-12 flex flex-col items-center justify-between gap-2 border-t border-[#EAE5DC] pt-6 text-[11px] text-[#8A857C] sm:flex-row">
                            <span>&copy; 2026 Atria Visual</span>
                            <span>Kebijakan privasi &middot; Syarat pemakaian</span>
                        </div>
                    </div>
                </footer>
            </div>

            {/* ================= MODAL 1: LIVE TRACKING KODE BOOKING ================= */}
            <Dialog open={trackModalOpen} onOpenChange={setTrackModalOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Lacak Progres Dokumentasi</DialogTitle>
                        <DialogDescription>
                            Masukkan kode booking proyekmu (contoh: <strong>AVMS-2026-001</strong>)
                            untuk melihat status pengerjaan dan tautan Google Drive.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleTrackSubmit} className="flex gap-2">
                        <Input
                            value={bookingCode}
                            onChange={(e) => setBookingCode(e.target.value)}
                            placeholder="AVMS-2026-001"
                        />
                        <Button type="submit" disabled={trackingLoading} className="bg-[#18181B]">
                            {trackingLoading ? 'Mencari...' : 'Cek'}
                        </Button>
                    </form>

                    {trackingError && (
                        <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                            {trackingError}
                        </div>
                    )}

                    {trackedProject && (
                        <div className="space-y-4 rounded-2xl border border-[#E6E0D6] bg-[#FAF8F5] p-4">
                            <div className="flex items-start justify-between gap-2">
                                <div>
                                    <Badge variant="outline" className="mb-1 text-[10px]">
                                        {trackedProject.project_code}
                                    </Badge>
                                    <h4 className="text-sm font-bold text-[#18181B]">
                                        {trackedProject.title}
                                    </h4>
                                    <p className="mt-0.5 flex items-center gap-1 text-xs text-[#6F6B62]">
                                        <MapPin className="h-3 w-3" /> {trackedProject.location} &middot;{' '}
                                        {trackedProject.event_date}
                                    </p>
                                </div>
                                <Badge className="bg-[#18181B] text-white uppercase">
                                    {trackedProject.payment_status.replace('_', ' ')}
                                </Badge>
                            </div>

                            {/* Stepper Progres */}
                            <div className="grid grid-cols-5 gap-1 pt-1">
                                {STATUS_STEPS.map((step, index) => {
                                    const currentIdx = STATUS_STEPS.findIndex(
                                        (s) => s.key === trackedProject.status
                                    );
                                    const active = index <= currentIdx;
                                    return (
                                        <div key={step.key} className="text-center">
                                            <div
                                                className={`h-1.5 rounded-full ${
                                                    active ? 'bg-[#18181B]' : 'bg-[#DFD9CE]'
                                                }`}
                                            />
                                            <span
                                                className={`mt-1 block text-[10px] ${
                                                    active
                                                        ? 'font-bold text-[#18181B]'
                                                        : 'text-[#8A857C]'
                                                }`}
                                            >
                                                {step.label}
                                            </span>
                                        </div>
                                    );
                                })}
                            </div>

                            {/* Info Tagihan & Tautan Google Drive */}
                            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-[#E6E0D6] pt-3 text-xs">
                                <div>
                                    <span className="text-[#6F6B62]">Sisa Tagihan: </span>
                                    <strong className="text-[#18181B]">
                                        {formatRupiah(trackedProject.remaining_balance)}
                                    </strong>
                                </div>

                                <div className="flex gap-2">
                                    {trackedProject.preview_gdrive_url && (
                                        <a
                                            href={trackedProject.preview_gdrive_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Button size="sm" variant="outline" className="h-7 text-xs">
                                                Preview Drive <ExternalLink className="ml-1 h-3 w-3" />
                                            </Button>
                                        </a>
                                    )}
                                    {trackedProject.final_gdrive_url && (
                                        <a
                                            href={trackedProject.final_gdrive_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Button
                                                size="sm"
                                                className="h-7 bg-[#18181B] text-xs text-white"
                                            >
                                                File Final <ExternalLink className="ml-1 h-3 w-3" />
                                            </Button>
                                        </a>
                                    )}
                                </div>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* ================= MODAL 2: CEK TANGGAL & INQUIRY (KE CRM LEADS) ================= */}
            <Dialog open={inquiryModalOpen} onOpenChange={setInquiryModalOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Cek Ketersediaan Tanggal</DialogTitle>
                        <DialogDescription>
                            Data akan langsung masuk ke sistem CRM Atria Visual untuk pengecekan
                            jadwal agar anti bentrok.
                        </DialogDescription>
                    </DialogHeader>

                    {inquirySent ? (
                        <div className="space-y-4 py-4 text-center">
                            <CheckCircle2 className="mx-auto h-10 w-10 text-emerald-600" />
                            <div className="space-y-1">
                                <h4 className="text-sm font-bold text-[#18181B]">
                                    Permintaan Jadwal Terkirim!
                                </h4>
                                <p className="text-xs text-[#6F6B62]">
                                    Admin kami segera mengecek ketersediaan crew dan menghubungi
                                    WhatsApp kamu.
                                </p>
                            </div>
                            <Button
                                onClick={() => setInquiryModalOpen(false)}
                                className="w-full bg-[#18181B]"
                            >
                                Selesai
                            </Button>
                        </div>
                    ) : (
                        <form onSubmit={handleInquirySubmit} className="space-y-3.5">
                            <div className="space-y-1.5">
                                <Label htmlFor="inq-name">Nama Lengkap / Pasangan</Label>
                                <Input
                                    id="inq-name"
                                    required
                                    placeholder="Contoh: Dimas & Laras"
                                    value={inquiryForm.data.name}
                                    onChange={(e) => inquiryForm.setData('name', e.target.value)}
                                />
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="inq-wa">Nomor WhatsApp</Label>
                                    <Input
                                        id="inq-wa"
                                        required
                                        placeholder="0812xxxxxxxx"
                                        value={inquiryForm.data.whatsapp}
                                        onChange={(e) =>
                                            inquiryForm.setData('whatsapp', e.target.value)
                                        }
                                    />
                                </div>

                                <div className="space-y-1.5">
                                    <Label>Jenis Layanan</Label>
                                    <Select
                                        value={inquiryForm.data.service_type}
                                        onValueChange={(val) =>
                                            inquiryForm.setData('service_type', val)
                                        }
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Wedding">Wedding</SelectItem>
                                            <SelectItem value="Lamaran">Lamaran</SelectItem>
                                            <SelectItem value="Prewedding">Prewedding</SelectItem>
                                            <SelectItem value="Event">Event</SelectItem>
                                            <SelectItem value="Tour">Tour</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="inq-date">Rencana Tanggal</Label>
                                    <Input
                                        id="inq-date"
                                        type="date"
                                        value={inquiryForm.data.event_date}
                                        onChange={(e) =>
                                            inquiryForm.setData('event_date', e.target.value)
                                        }
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="inq-loc">Lokasi / Gedung</Label>
                                    <Input
                                        id="inq-loc"
                                        placeholder="Contoh: Solo / Karanganyar"
                                        value={inquiryForm.data.location}
                                        onChange={(e) =>
                                            inquiryForm.setData('location', e.target.value)
                                        }
                                    />
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="inq-notes">Catatan / Paket Pilihan</Label>
                                <Textarea
                                    id="inq-notes"
                                    rows={2}
                                    placeholder="Ceritakan konsep acara atau paket yang diminati..."
                                    value={inquiryForm.data.notes}
                                    onChange={(e) => inquiryForm.setData('notes', e.target.value)}
                                />
                            </div>

                            <Button
                                type="submit"
                                disabled={inquiryForm.processing}
                                className="w-full bg-[#18181B] text-white hover:bg-[#323236]"
                            >
                                <MessageSquare className="mr-2 h-4 w-4" />
                                {inquiryForm.processing
                                    ? 'Mengirim...'
                                    : 'Kirim & Cek Jadwal'}
                            </Button>
                        </form>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
