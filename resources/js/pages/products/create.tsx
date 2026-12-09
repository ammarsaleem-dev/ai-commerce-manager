import { Head, Link, useForm } from '@inertiajs/react';
import AppLayout from '../../layouts/app-layout';

type SupplierOption = {
    id: number;
    name: string;
};

type ProductSupplier = {
    id: number | '';
    purchase_price: string;
    supplier_sku: string;
    min_order_quantity: number;
    is_available: boolean;
};

type ProductForm = {
    name: string;
    sku: string;
    barcode: string;
    description: string;
    unit: string;
    selling_price: string;
    is_active: boolean;
    suppliers: ProductSupplier[];
};

export default function Create({
    suppliers,
}: {
    suppliers: SupplierOption[];
}) {
    const { data, setData, post, processing, errors } =
        useForm<ProductForm>({
            name: '',
            sku: '',
            barcode: '',
            description: '',
            unit: 'piece',
            selling_price: '',
            is_active: true,
            suppliers: [],
        });

    const addSupplier = () => {
        setData('suppliers', [
            ...data.suppliers,
            {
                id: '',
                purchase_price: '',
                supplier_sku: '',
                min_order_quantity: 1,
                is_available: true,
            },
        ]);
    };

    const updateSupplier = (
        index: number,
        field: keyof ProductSupplier,
        value: string | number | boolean,
    ) => {
        const updated = [...data.suppliers];

        updated[index] = {
            ...updated[index],
            [field]: value,
        };

        setData('suppliers', updated);
    };

    const removeSupplier = (index: number) => {
        setData(
            'suppliers',
            data.suppliers.filter((_, i) => i !== index),
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/products');
    };

    const inputClass =
        'w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-1 focus:ring-blue-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:bg-gray-800';
    const labelClass =
        'mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300';

    const errorClass = 'mt-1 text-xs text-red-500';

    return (
        <AppLayout title="Add Product">
            <Head title="Add Product" />

            <div className="space-y-6 rounded-xl bg-gray-50 p-4 text-gray-900 dark:bg-gray-900 dark:text-gray-100 md:p-6">                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            Add Product
                        </h1>

                        <p className="mt-1 text-sm text-gray-500">
                            Create a new product and assign its suppliers.
                        </p>
                    </div>

                    <Link
                        href="/products"
                        className="rounded-lg border border-gray-300 px-4 py-2 text-sm hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800"
                    >
                        Back
                    </Link>
                </div>

                <form onSubmit={submit} className="space-y-6">
                    {/* Product Information */}
                    <section className="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-950">
                        <h2 className="mb-5 text-lg font-semibold text-gray-900 dark:text-white">
                            Product Information
                        </h2>

                        <div className="grid gap-5 md:grid-cols-2">
                            <div>
                                <label className={labelClass}>
                                    Product Name *
                                </label>

                                <input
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

                            <div>
                                <label className={labelClass}>SKU *</label>

                                <input
                                    className={inputClass}
                                    value={data.sku}
                                    onChange={(e) =>
                                        setData('sku', e.target.value)
                                    }
                                />

                                {errors.sku && (
                                    <p className={errorClass}>
                                        {errors.sku}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className={labelClass}>Barcode</label>

                                <input
                                    className={inputClass}
                                    value={data.barcode}
                                    onChange={(e) =>
                                        setData('barcode', e.target.value)
                                    }
                                />
                            </div>

                            <div>
                                <label className={labelClass}>
                                    Unit *
                                </label>

                                <select
                                    className={inputClass}
                                    value={data.unit}
                                    onChange={(e) =>
                                        setData('unit', e.target.value)
                                    }
                                >
                                    <option value="piece">Piece</option>
                                    <option value="box">Box</option>
                                    <option value="kg">Kilogram</option>
                                    <option value="liter">Liter</option>
                                    <option value="set">Set</option>
                                </select>
                            </div>

                            <div>
                                <label className={labelClass}>
                                    Selling Price *
                                </label>

                                <input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    className={inputClass}
                                    value={data.selling_price}
                                    onChange={(e) =>
                                        setData(
                                            'selling_price',
                                            e.target.value,
                                        )
                                    }
                                />

                                {errors.selling_price && (
                                    <p className={errorClass}>
                                        {errors.selling_price}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className={labelClass}>
                                    Product Status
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
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>

                            <div className="md:col-span-2">
                                <label className={labelClass}>
                                    Description
                                </label>

                                <textarea
                                    rows={3}
                                    className={inputClass}
                                    value={data.description}
                                    onChange={(e) =>
                                        setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                    </section>

                    {/* Suppliers */}
                    <section className="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-gray-950">
                        <div className="mb-5 flex items-center justify-between">
                            <div>
                                <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                                    Product Suppliers
                                </h2>

                                <p className="mt-1 text-sm text-gray-500">
                                    You can assign multiple suppliers to this
                                    product.
                                </p>
                            </div>

                            <button
                                type="button"
                                onClick={addSupplier}
                                disabled={suppliers.length === 0}
                                className="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                + Add Supplier
                            </button>
                        </div>

                        {suppliers.length === 0 && (
                            <p className="rounded-lg bg-yellow-50 p-4 text-sm text-yellow-700">
                                No active suppliers found. Add a supplier
                                before assigning one to this product.
                            </p>
                        )}

                        <div className="space-y-5">
                            {data.suppliers.map((supplier, index) => (
                                <div
                                    key={index}
                                    className="rounded-lg border border-gray-200 p-4 dark:border-gray-700"
                                >
                                    <div className="mb-4 flex items-center justify-between">
                                        <h3 className="font-medium">
                                            Supplier #{index + 1}
                                        </h3>

                                        <button
                                            type="button"
                                            onClick={() =>
                                                removeSupplier(index)
                                            }
                                            className="text-sm text-red-600 hover:text-red-700"
                                        >
                                            Remove
                                        </button>
                                    </div>

                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div>
                                            <label className={labelClass}>
                                                Supplier *
                                            </label>

                                            <select
                                                className={inputClass}
                                                value={supplier.id}
                                                onChange={(e) =>
                                                    updateSupplier(
                                                        index,
                                                        'id',
                                                        e.target.value
                                                            ? Number(
                                                                e.target
                                                                    .value,
                                                            )
                                                            : '',
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Select Supplier
                                                </option>

                                                {suppliers.map((option) => (
                                                    <option
                                                        key={option.id}
                                                        value={option.id}
                                                    >
                                                        {option.name}
                                                    </option>
                                                ))}
                                            </select>

                                            {errors[
                                                `suppliers.${index}.id`
                                            ] && (
                                                    <p className={errorClass}>
                                                        {
                                                            errors[
                                                            `suppliers.${index}.id`
                                                            ]
                                                        }
                                                    </p>
                                                )}
                                        </div>

                                        <div>
                                            <label className={labelClass}>
                                                Purchase Price *
                                            </label>

                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                className={inputClass}
                                                value={supplier.purchase_price}
                                                onChange={(e) =>
                                                    updateSupplier(
                                                        index,
                                                        'purchase_price',
                                                        e.target.value,
                                                    )
                                                }
                                            />

                                            {errors[
                                                `suppliers.${index}.purchase_price`
                                            ] && (
                                                    <p className={errorClass}>
                                                        {
                                                            errors[
                                                            `suppliers.${index}.purchase_price`
                                                            ]
                                                        }
                                                    </p>
                                                )}
                                        </div>

                                        <div>
                                            <label className={labelClass}>
                                                Supplier SKU
                                            </label>

                                            <input
                                                className={inputClass}
                                                value={supplier.supplier_sku}
                                                onChange={(e) =>
                                                    updateSupplier(
                                                        index,
                                                        'supplier_sku',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>

                                        <div>
                                            <label className={labelClass}>
                                                Minimum Order Quantity *
                                            </label>

                                            <input
                                                type="number"
                                                min="1"
                                                className={inputClass}
                                                value={
                                                    supplier.min_order_quantity
                                                }
                                                onChange={(e) =>
                                                    updateSupplier(
                                                        index,
                                                        'min_order_quantity',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </div>

                                        <div>
                                            <label className={labelClass}>
                                                Availability
                                            </label>

                                            <select
                                                className={inputClass}
                                                value={
                                                    supplier.is_available
                                                        ? '1'
                                                        : '0'
                                                }
                                                onChange={(e) =>
                                                    updateSupplier(
                                                        index,
                                                        'is_available',
                                                        e.target.value === '1',
                                                    )
                                                }
                                            >
                                                <option value="1">
                                                    Available
                                                </option>
                                                <option value="0">
                                                    Unavailable
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* Actions */}
                    <div className="flex justify-end gap-3">
                        <Link
                            href="/products"
                            className="rounded-lg border border-gray-300 px-5 py-2.5 text-sm dark:border-gray-700"
                        >
                            Cancel
                        </Link>

                        <button
                            type="submit"
                            disabled={processing}
                            className="rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {processing ? 'Saving...' : 'Save Product'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}