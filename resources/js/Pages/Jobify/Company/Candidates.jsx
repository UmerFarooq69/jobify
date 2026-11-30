import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import JobifyLayout from '@/Layouts/JobifyLayout';

export default function Candidates({ candidates, filters, jobs, stages }) {
    const [q, setQ] = useState(filters.q ?? '');
    const [modal, setModal] = useState(null);
    const [jobId, setJobId] = useState('');
    const [stageId, setStageId] = useState('');

    const jobStages = stages.filter(s => s.job_requisition_id == jobId);

    function search(e) {
        e.preventDefault();
        router.get('/employer/candidates', { q }, { preserveState: true });
    }

    function addToPipeline(e) {
        e.preventDefault();
        router.post('/employer/candidates/add-to-pipeline', {
            candidate_profile_id: modal.candidate.id,
            job_id: jobId,
            stage_id: stageId,
        }, { onSuccess: () => setModal(null) });
    }

    return (
        <JobifyLayout title="Candidates">
            <div className="max-w-4xl mx-auto space-y-5">
                <h1 className="text-xl font-bold text-gray-900">Candidates</h1>

                {/* Search */}
                <form onSubmit={search} className="flex gap-2">
                    <input
                        value={q}
                        onChange={e => setQ(e.target.value)}
                        placeholder="Search by name, skill or headline..."
                        className="flex-1 rounded-xl border border-gray-200 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300"
                    />
                    <button type="submit" className="rounded-xl px-5 py-2.5 text-sm font-semibold text-white" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                        Search
                    </button>
                </form>

                {/* Results */}
                <div className="bg-white rounded-2xl shadow-sm ring-1 ring-gray-100 divide-y divide-gray-100">
                    {candidates.data.length === 0 && (
                        <div className="p-8 text-center text-gray-400 text-sm">No candidates found. Try a different search.</div>
                    )}
                    {candidates.data.map(c => (
                        <div key={c.id} className="flex items-center gap-4 px-5 py-4">
                            <div className="h-10 w-10 rounded-xl flex-shrink-0 overflow-hidden flex items-center justify-center font-bold text-white text-sm" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                {c.photo_path
                                    ? <img src={`/storage/${c.photo_path}`} className="w-full h-full object-cover" alt="" />
                                    : (c.user?.first_name?.[0] ?? 'C')}
                            </div>
                            <div className="flex-1 min-w-0">
                                <div className="text-sm font-semibold text-gray-900">
                                    {c.user ? (`${c.user.first_name ?? ''} ${c.user.last_name ?? ''}`).trim() || c.user.email : 'Candidate'}
                                </div>
                                {c.headline && <div className="text-xs text-gray-500 truncate">{c.headline}</div>}
                                {(c.skills ?? []).length > 0 && (
                                    <div className="flex flex-wrap gap-1 mt-1.5">
                                        {c.skills.slice(0, 5).map(sk => (
                                            <span key={sk} className="text-[10px] font-medium px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">{sk}</span>
                                        ))}
                                    </div>
                                )}
                            </div>
                            <div className="flex gap-2 flex-shrink-0">
                                <Link href={`/employer/messages?candidate=${c.id}`}
                                    className="rounded-lg px-3 py-1.5 text-xs font-medium border border-gray-200 text-gray-600 hover:bg-gray-50 transition">
                                    Message
                                </Link>
                                <button onClick={() => { setModal({ candidate: c }); setJobId(''); setStageId(''); }}
                                    className="rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition hover:opacity-90" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                    Add to Pipeline
                                </button>
                            </div>
                        </div>
                    ))}
                </div>

                {/* Pagination */}
                {candidates.last_page > 1 && (
                    <div className="flex gap-2 justify-center">
                        {candidates.links.map((link, i) => (
                            <Link key={i} href={link.url ?? '#'}
                                className={`px-3 py-1.5 rounded-lg text-xs font-medium transition ${link.active ? 'text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50'}`}
                                style={link.active ? { background: 'linear-gradient(135deg,#38009A,#9E0059)' } : {}}
                                dangerouslySetInnerHTML={{ __html: link.label }} />
                        ))}
                    </div>
                )}
            </div>

            {/* Add to Pipeline modal */}
            {modal && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40">
                    <div className="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 p-6">
                        <h2 className="text-base font-bold text-gray-900 mb-4">Add to Pipeline</h2>
                        <form onSubmit={addToPipeline} className="space-y-3">
                            <div>
                                <label className="text-xs font-semibold text-gray-600 block mb-1">Select Job</label>
                                <select value={jobId} onChange={e => { setJobId(e.target.value); setStageId(''); }}
                                    className="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300" required>
                                    <option value="">— choose a job —</option>
                                    {jobs.map(j => <option key={j.id} value={j.id}>{j.title}</option>)}
                                </select>
                            </div>
                            {jobId && (
                                <div>
                                    <label className="text-xs font-semibold text-gray-600 block mb-1">Select Stage</label>
                                    <select value={stageId} onChange={e => setStageId(e.target.value)}
                                        className="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-purple-300" required>
                                        <option value="">— choose a stage —</option>
                                        {jobStages.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                                    </select>
                                </div>
                            )}
                            <div className="flex gap-2 pt-2">
                                <button type="button" onClick={() => setModal(null)}
                                    className="flex-1 rounded-xl border border-gray-200 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">
                                    Cancel
                                </button>
                                <button type="submit" disabled={!jobId || !stageId}
                                    className="flex-1 rounded-xl py-2 text-sm font-semibold text-white disabled:opacity-40" style={{ background: 'linear-gradient(135deg,#38009A,#9E0059)' }}>
                                    Add
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </JobifyLayout>
    );
}
