export type ClinicalEntry = {
    id: string;
    category: string;
    body: string;
};

export const sections: Array<{ category: string; title: string }> = [
    { category: 'complaint', title: 'Complaints' },
    { category: 'present_illness', title: 'History of presenting illness' },
    { category: 'medical_history', title: 'Medical history' },
    { category: 'surgical_history', title: 'Surgical history' },
    { category: 'family_history', title: 'Family history' },
    { category: 'social_history', title: 'Social history' },
    { category: 'economic_history', title: 'Economic history' },
    { category: 'allergy', title: 'Allergies' },
    { category: 'impression', title: 'Impressions' },
];
