export type Component = {
    id: string;
    name: string;
    unit: string | null;
    lower_limit: number | null;
    upper_limit: number | null;
    reference_range: string | null;
    value: string;
    interpretation: string | null;
    is_anomalous: boolean;
};

export type LabOrder = {
    id: string;
    name: string;
    status: 'ordered' | 'sample_collected' | 'completed';
    payment_status: 'paid' | 'unpaid' | 'insured' | 'emergency';
    can_remove: boolean;
    ordered_at: string;
    ordered_by: string;
    clinical_notes: string | null;
    default_specimen: string | null;
    sample: {
        specimen: string | null;
        collected_at: string;
        received_at: string | null;
        turnaround_time: number | null;
        turnaround_unit: 'minutes' | 'hours' | 'days' | null;
        condition: string | null;
        tag: string | null;
        collected_by: string | null;
    } | null;
    components: Component[];
};

export type LabVisit = {
    visit_id: string;
    name: string;
    patient_number: string;
    sex: string | null;
    age_years: number | null;
    emergency: boolean;
    payer: { name: string; type: string };
    location: string | null;
    sent_by_doctor: boolean;
    orders: LabOrder[];
    services: Array<{ id: string; name: string; price: string | null }>;
};

export type QueuedPatient = {
    visit_id: string;
    name: string;
    patient_number: string;
    emergency: boolean;
    at_cashier: boolean;
};

export function statusLabel(order: LabOrder): string {
    if (order.status === 'completed') {
        return 'Results submitted';
    }

    if (order.status === 'sample_collected') {
        return 'Waiting for results';
    }

    return order.payment_status === 'unpaid'
        ? 'Awaiting payment'
        : 'Awaiting sample';
}
