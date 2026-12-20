import { useEffect, useMemo, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, usePage } from '@inertiajs/react';
import { EBOOK_GUIDE_CONTAINERS } from '@/Data/ebookGuideData';
import GuideBannerHeader from '@/Components/Guide/GuideBannerHeader';
import GuideSidebarToc from '@/Components/Guide/GuideSidebarToc';
import GuideContainerCard from '@/Components/Guide/GuideContainerCard';
import { SearchX } from 'lucide-react';

export default function Index() {
    const { user, permissions = [] } = usePage().props.auth;
    const isSuperAdmin = user?.role === 'super_admin';

    const roleVisibleContainers = useMemo(
        () => EBOOK_GUIDE_CONTAINERS.filter((item) => !item.superAdminOnly || isSuperAdmin),
        [isSuperAdmin]
    );

    const [search, setSearch] = useState('');
    const [expandedIds, setExpandedIds] = useState(() => roleVisibleContainers.map((c) => c.id));
    const [activeId, setActiveId] = useState(() => roleVisibleContainers[0]?.id || 'dashboard');

    const filteredContainers = useMemo(() => {
        const q = search.toLowerCase().trim();
        if (!q) return roleVisibleContainers;
        return roleVisibleContainers.filter((c) => {
            const haystack = [
                c.title,
                c.subtitle,
                c.purpose,
                ...(c.workflow || []),
                ...(c.glossary || []).flatMap((g) => [g.term, g.definition]),
                ...(c.outputs || []),
                ...(c.faqs || []).flatMap((f) => [f.question, f.answer]),
            ]
                .join(' ')
                .toLowerCase();
            return haystack.includes(q);
        });
    }, [roleVisibleContainers, search]);

    useEffect(() => {
        if (search.trim()) {
            setExpandedIds(filteredContainers.map((c) => c.id));
        }
    }, [search, filteredContainers]);

    useEffect(() => {
        if (filteredContainers.length === 0 || typeof IntersectionObserver === 'undefined') return;
        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries.find((e) => e.isIntersecting);
                if (visible?.target?.id) {
                    setActiveId(visible.target.id);
                }
            },
            { rootMargin: '-20% 0px -65% 0px' }
        );

        filteredContainers.forEach((c) => {
            const el = document.getElementById(c.id);
            if (el) observer.observe(el);
        });

        return () => observer.disconnect();
    }, [filteredContainers]);

    const allExpanded =
        filteredContainers.length > 0 && filteredContainers.every((c) => expandedIds.includes(c.id));

    const handleToggleExpandAll = () => {
        setExpandedIds(allExpanded ? [] : filteredContainers.map((c) => c.id));
    };

    const handleToggleCard = (id) => {
        setExpandedIds((prev) => (prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id]));
    };

    const handleJumpTo = (id) => {
        setActiveId(id);
        setExpandedIds((prev) => (prev.includes(id) ? prev : [...prev, id]));
        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const canAccess = (requiredPermission) => {
        if (!requiredPermission) return true;
        if (isSuperAdmin) return true;
        if (requiredPermission === 'super_admin') return false;
        return permissions.includes(requiredPermission);
    };

    return (
        <AuthenticatedLayout>
            <Head title="E-Book Panduan Sistem - SIAK PT BSP" />

            <GuideBannerHeader
                search={search}
                onSearchChange={setSearch}
                visibleCount={filteredContainers.length}
                totalCount={roleVisibleContainers.length}
                allExpanded={allExpanded}
                onToggleExpandAll={handleToggleExpandAll}
            />

            <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <GuideSidebarToc
                    containers={filteredContainers}
                    activeId={activeId}
                    onJumpTo={handleJumpTo}
                />

                <div className="lg:col-span-8 xl:col-span-9 print:col-span-12 space-y-5">
                    {filteredContainers.length === 0 ? (
                        <div className="bg-white rounded-2xl border border-gray-200 p-10 text-center space-y-3">
                            <SearchX className="h-10 w-10 text-gray-300 mx-auto" />
                            <div>
                                <h3 className="text-sm font-bold text-gray-800">
                                    Topik atau istilah "{search}" tidak ditemukan
                                </h3>
                                <p className="text-xs text-gray-500 mt-1">
                                    Coba kata kunci lain seperti "Polaritas", "Tembusan", "RSVP", atau "E-Notulen".
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSearch('')}
                                className="inline-flex items-center rounded-lg bg-[#194f2b] px-4 py-2 text-xs font-semibold text-white hover:bg-[#123b20] transition"
                            >
                                Tampilkan Semua Bab Panduan
                            </button>
                        </div>
                    ) : (
                        filteredContainers.map((container, idx) => (
                            <GuideContainerCard
                                key={container.id}
                                container={container}
                                chapterNumber={idx + 1}
                                isExpanded={expandedIds.includes(container.id)}
                                onToggleExpand={() => handleToggleCard(container.id)}
                                canAccessModule={canAccess(container.requiredPermission)}
                            />
                        ))
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
