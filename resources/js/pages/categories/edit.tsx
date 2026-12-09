import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

type ParentOption = {
    id: number;
    name: string;
};

type Category = {
    id: number;
    parent_id: number | null;
    name: string;
    description: string | null;
    is_active: boolean;
};

type CategoryForm = {
    parent_id: number | '';
    name: string;
    description: string;
    is_active: boolean;
};

export default function Edit({
    category,
    parents,
}: {
    category: Category;
    parents: ParentOption[];
}) {
    const { t } = useTranslation();

    const { data, setData, put, processing, errors } =
        useForm<CategoryForm>({
            parent_id: category.parent_id ?? '',
            name: category.name,
            description: category.description ?? '',
            is_active: category.is_active,
        });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/categories/${category.id}`);
    };

    const inputClass =
        'w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:bg-gray-800';

    const labelClass =
        'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';

    const errorClass = 'mt-1 text-xs text-red-500';

    return (
        <AppLayout title={t('Edit Category')}>
            <Head title={t('Edit Category')} />

            <div className="space-y-6 rounded-xl bg-gray-50 p-4 text-gray-900 dark:bg-gray-900 dark:text-gray-100 md:p-6">

                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            {t('Edit Category')}
                        </h1>

                        <p className="mt-1 text-sm text-gray-500">
                            {t('Update category information')}
                        </p>
                    </div>

                    <Link
                        href="/categories"
                        className="rounded-lg border border-gray-300 px-4 py-2 text-sm hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                    >
                        {t('Back')}
                    </Link>
                </div>

                <form onSubmit={submit} className="space-y-6">

                    {/* Category Information */}
                    <section className="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-950">

                        <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                            {t('Category Information')}
                        </h2>

                        <div className="grid gap-5 md:grid-cols-2">

                            {/* Category Name */}
                            <div>
                                <label className={labelClass}>
                                    {t('Category Name')} *
                                </label>

                                <input
                                    type="text"
                                    className={inputClass}
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                />

                                {errors.name && (
                                    <p className={errorClass}>
                                        {errors.name}
                                    </p>
                                )}
                            </div>

                            {/* Parent Category */}
                            <div>
                                <label className={labelClass}>
                                    {t('Parent Category')}
                                </label>

                                <select
                                    className={inputClass}
                                    value={data.parent_id}
                                    onChange={(e) =>
                                        setData(
                                            'parent_id',
                                            e.target.value
                                                ? Number(e.target.value)
                                                : '',
                                        )
                                    }
                                >
                                    <option value="">
                                        {t('Main Category')}
                                    </option>

                                    {parents.map((parent) => (
                                        <option
                                            key={parent.id}
                                            value={parent.id}
                                        >
                                            {parent.name}
                                        </option>
                                    ))}
                                </select>

                                {errors.parent_id && (
                                    <p className={errorClass}>
                                        {errors.parent_id}
                                    </p>
                                )}

                                <p className="mt-1 text-xs text-gray-500">
                                    {t('Leave empty to create a main category')}
                                </p>
                            </div>

                            {/* Status */}
                            <div>
                                <label className={labelClass}>
                                    {t('Category Status')}
                                </label>

                                <select
                                    className={inputClass}
                                    value={data.is_active ? '1' : '0'}
                                    onChange={(e) =>
                                        setData(
                                            'is_active',
                                            e.target.value === '1',
                                        )
                                    }
                                >
                                    <option value="1">
                                        {t('Active')}
                                    </option>

                                    <option value="0">
                                        {t('Inactive')}
                                    </option>
                                </select>
                            </div>

                            {/* Description */}
                            <div className="md:col-span-2">
                                <label className={labelClass}>
                                    {t('Description')}
                                </label>

                                <textarea
                                    rows={4}
                                    className={inputClass}
                                    value={data.description}
                                    onChange={(e) =>
                                        setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                />

                                {errors.description && (
                                    <p className={errorClass}>
                                        {errors.description}
                                    </p>
                                )}
                            </div>
                        </div>
                    </section>

                    {/* Actions */}
                    <div className="flex justify-end gap-3">

                        <Link
                            href="/categories"
                            className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm dark:border-gray-700"
                        >
                            {t('Cancel')}
                        </Link>

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 disabled:opacity-50"
                        >
                            {processing
                                ? t('Saving...')
                                : t('Update Category')}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}