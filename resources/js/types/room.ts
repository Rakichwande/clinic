export type RoomType =
    | 'reception'
    | 'triage'
    | 'consultation'
    | 'laboratory'
    | 'billing'
    | 'pharmacy';

export type RoomSummary = {
    id: string;
    name: string;
    type: RoomType;
};
