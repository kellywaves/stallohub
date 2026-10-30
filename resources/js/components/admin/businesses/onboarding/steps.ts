import type { FieldName } from './types';

export const steps: Array<{
    title: string;
    fields: FieldName[];
    required: FieldName[];
}> = [
    {
        title: 'Business information',
        fields: [
            'name',
            'type',
            'description',
            'email',
            'phone',
            'address',
            'city',
            'region',
            'country',
            'latitude',
            'longitude',
            'mapbox_id',
            'currency',
            'logo',
            'cover',
        ],
        required: ['name', 'type', 'email', 'mapbox_id', 'currency'],
    },
    {
        title: 'Assign owner',
        fields: ['owner_name', 'owner_phone', 'owner_email'],
        required: ['owner_name', 'owner_phone'],
    },
    {
        title: 'Review',
        fields: [],
        required: [],
    },
];

export const reviewStep = steps.length - 1;
