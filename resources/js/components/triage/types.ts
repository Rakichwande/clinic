export type VitalValue = number | string | null;

export type LatestVitals = {
    recorded_at: string;
    temperature_c: VitalValue;
    pulse_rate: VitalValue;
    respiratory_rate: VitalValue;
    systolic_bp: VitalValue;
    diastolic_bp: VitalValue;
    oxygen_saturation: VitalValue;
    weight_kg: VitalValue;
    height_cm: VitalValue;
    bmi: number | null;
    pain_score: VitalValue;
    notes: string | null;
    abnormal_flags: string[];
};

export type TriageQueueEntry = {
    id: string;
    emergency: boolean;
    status: 'waiting' | 'triaged';
    room: string | null;
    queued_at: string;
    from_room: string | null;
    minutes_since_arrived: number | null;
    patient: {
        name: string;
        surname: string;
        other_names: string | null;
        patient_number: string;
        age_years: number | null;
        age_estimated: boolean;
        sex: string | null;
        residence: string | null;
        occupation: string | null;
    };
    visit: {
        id: string;
        payer: string | null;
        note: string | null;
        procedures: Array<{
            id: string;
            name: string;
            quantity: number;
            notes: string | null;
        }>;
    };
    latest_vitals: LatestVitals | null;
};

export type TriageRoom = {
    id: string;
    name: string;
    patients: number;
};

export type PaginatedQueue = {
    data: TriageQueueEntry[];
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};
