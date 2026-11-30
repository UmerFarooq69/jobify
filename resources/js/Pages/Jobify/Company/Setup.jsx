import { useForm } from '@inertiajs/react';
import { Link } from '@inertiajs/react';

const BRAND = 'linear-gradient(135deg, #38009A, #9E0059)';
const RING  = '#9E0059';

export default function CompanySetup() {
    const { data, setData, post, processing, errors } = useForm({
        name: '', industry: '', size: '', city: '', country: 'PK', website: '',
        password: '', password_confirmation: '',
    });

    const submit = (e) => { e.preventDefault(); post('/employer/setup'); };

    const industries = ['Technology','Finance','Healthcare','Education','Construction','Oil & Gas','Retail','Hospitality','Logistics','Manufacturing','Government','Other'];
    const sizes = ['1-10','11-50','51-200','201-500','501-1000','1000+'];

    const inputCls = 'w-full border border-gray-200 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:border-transparent bg-white';

    return (
        <div className="min-h-screen bg-gradient-to-br from-purple-50 to-white flex items-center justify-center p-4">
            <div className="w-full max-w-lg">
                {/* Header */}
                <div className="text-center mb-8">
                    <Link href="/">
                        <img src="/assets/images/logo/logo.jpg" alt="Jobify" className="h-12 w-auto mx-auto object-contain" onError={e => { e.target.style.display='none'; }} />
                    </Link>
                    <h1 className="text-2xl font-bold text-gray-900 mt-4">Set up your company</h1>
                    <p className="text-gray-500 mt-1 text-sm">Tell candidates about your organization</p>
                </div>

                <div className="bg-white rounded-2xl border border-gray-200 p-8 shadow-sm">
                    <form onSubmit={submit} className="space-y-5">

                        {/* Company Name */}
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1.5">Company Name <span className="text-red-500">*</span></label>
                            <input value={data.name} onChange={e => setData('name', e.target.value)} required
                                placeholder="e.g. Acme Corporation" className={inputCls} style={{'--tw-ring-color': RING}} />
                            {errors.name && <p className="text-red-500 text-xs mt-1">{errors.name}</p>}
                        </div>

                        {/* Industry */}
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1.5">Industry <span className="text-red-500">*</span></label>
                            <select value={data.industry} onChange={e => setData('industry', e.target.value)} required className={inputCls}>
                                <option value="">Select industry</option>
                                {industries.map(i => <option key={i} value={i}>{i}</option>)}
                            </select>
                            {errors.industry && <p className="text-red-500 text-xs mt-1">{errors.industry}</p>}
                        </div>

                        {/* Size + City */}
                        <div className="grid grid-cols-2 gap-4">
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1.5">Company Size</label>
                                <select value={data.size} onChange={e => setData('size', e.target.value)} className={inputCls}>
                                    <option value="">Select size</option>
                                    {sizes.map(s => <option key={s} value={s}>{s}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 mb-1.5">City</label>
                                <input value={data.city} onChange={e => setData('city', e.target.value)}
                                    placeholder="e.g. Lahore" className={inputCls} />
                            </div>
                        </div>

                        {/* Website */}
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1.5">Website</label>
                            <input value={data.website} onChange={e => setData('website', e.target.value)}
                                placeholder="https://company.com" className={inputCls} />
                        </div>

                        {/* Password section */}
                        <div className="border-t border-gray-100 pt-5">
                            <p className="text-sm font-semibold text-gray-700 mb-4">Set a password to log in next time</p>
                            <div className="space-y-4">
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Password <span className="text-red-500">*</span></label>
                                    <input type="password" value={data.password} onChange={e => setData('password', e.target.value)} required minLength={8}
                                        placeholder="Minimum 8 characters" className={inputCls} />
                                    {errors.password && <p className="text-red-500 text-xs mt-1">{errors.password}</p>}
                                </div>
                                <div>
                                    <label className="block text-sm font-medium text-gray-700 mb-1.5">Confirm Password <span className="text-red-500">*</span></label>
                                    <input type="password" value={data.password_confirmation} onChange={e => setData('password_confirmation', e.target.value)} required
                                        placeholder="Repeat your password" className={inputCls} />
                                    {errors.password_confirmation && <p className="text-red-500 text-xs mt-1">{errors.password_confirmation}</p>}
                                </div>
                            </div>
                        </div>

                        <button type="submit" disabled={processing}
                            className="w-full py-3 rounded-xl text-sm font-semibold text-white transition disabled:opacity-60"
                            style={{ background: BRAND }}>
                            {processing ? 'Creating...' : 'Create Company Profile'}
                        </button>
                    </form>

                    <div className="mt-6 text-center text-sm text-gray-500">
                        Already have an account?{' '}
                        <Link href="/employer/login" className="font-semibold" style={{ color: '#9E0059' }}>
                            Sign In
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    );
}
