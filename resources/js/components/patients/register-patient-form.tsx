import { Form } from '@inertiajs/react';
import PatientController from '@/actions/App/Http/Controllers/PatientController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function RegisterPatientForm({
    insurers,
    onDone,
}: {
    insurers: { id: string; name: string }[];
    onDone: () => void;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Register new patient</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    {...PatientController.store.form()}
                    resetOnSuccess
                    onSuccess={onDone}
                    className="grid gap-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <fieldset className="grid gap-3 border-t pt-4">
                                <legend className="sr-only">Identity</legend>
                                <p aria-hidden="true" className="font-semibold">
                                    Identity
                                </p>
                                <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="surname">
                                            Surname *
                                        </Label>
                                        <Input
                                            id="surname"
                                            name="surname"
                                            required
                                            maxLength={100}
                                        />
                                        <InputError message={errors.surname} />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="other_names">
                                            Other names *
                                        </Label>
                                        <Input
                                            id="other_names"
                                            name="other_names"
                                            required
                                            maxLength={150}
                                        />
                                        <InputError
                                            message={errors.other_names}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="sex">Sex *</Label>
                                        <select
                                            id="sex"
                                            name="sex"
                                            required
                                            defaultValue=""
                                            className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">Select sex</option>
                                            <option value="female">
                                                Female
                                            </option>
                                            <option value="male">Male</option>
                                            <option value="other">Other</option>
                                        </select>
                                        <InputError message={errors.sex} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="date_of_birth">
                                            Date of birth
                                        </Label>
                                        <Input
                                            id="date_of_birth"
                                            name="date_of_birth"
                                            type="date"
                                        />
                                        <InputError
                                            message={errors.date_of_birth}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="age_years">Age</Label>
                                        <Input
                                            id="age_years"
                                            name="age_years"
                                            type="number"
                                            min={0}
                                            max={130}
                                        />
                                        <InputError
                                            message={errors.age_years}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="hidden"
                                                name="age_estimated"
                                                value="0"
                                            />
                                            <input
                                                type="checkbox"
                                                name="age_estimated"
                                                value="1"
                                            />
                                            Age is estimated
                                        </label>
                                        <InputError
                                            message={errors.age_estimated}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="id_type">ID type</Label>
                                        <select
                                            id="id_type"
                                            name="id_type"
                                            defaultValue=""
                                            className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="">
                                                Select ID type
                                            </option>
                                            <option value="national_id">
                                                National ID
                                            </option>
                                            <option value="passport">
                                                Passport
                                            </option>
                                            <option value="refugee_id">
                                                Refugee ID
                                            </option>
                                            <option value="other">Other</option>
                                        </select>
                                        <InputError message={errors.id_type} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="national_id">
                                            ID number
                                        </Label>
                                        <Input
                                            id="national_id"
                                            name="national_id"
                                            maxLength={255}
                                        />
                                        <InputError
                                            message={errors.national_id}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="nationality">
                                            Nationality
                                        </Label>
                                        <Input
                                            id="nationality"
                                            name="nationality"
                                            defaultValue="South Sudanese"
                                            maxLength={100}
                                        />
                                        <InputError
                                            message={errors.nationality}
                                        />
                                    </div>
                                </div>
                            </fieldset>
                            <fieldset className="grid gap-3 border-t pt-4">
                                <legend className="sr-only">Contact</legend>
                                <p aria-hidden="true" className="font-semibold">
                                    Contact
                                </p>
                                <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            Telephone 1
                                        </Label>
                                        <Input
                                            id="phone"
                                            name="phone"
                                            maxLength={50}
                                        />
                                        <InputError message={errors.phone} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone_alt">
                                            Telephone 2
                                        </Label>
                                        <Input
                                            id="phone_alt"
                                            name="phone_alt"
                                            maxLength={50}
                                        />
                                        <InputError
                                            message={errors.phone_alt}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="address">
                                            Residence
                                        </Label>
                                        <Input
                                            id="address"
                                            name="address"
                                            maxLength={1000}
                                        />
                                        <InputError message={errors.address} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="town">Town</Label>
                                        <Input
                                            id="town"
                                            name="town"
                                            maxLength={255}
                                        />
                                        <InputError message={errors.town} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="occupation">
                                            Occupation
                                        </Label>
                                        <Input
                                            id="occupation"
                                            name="occupation"
                                            maxLength={255}
                                        />
                                        <InputError
                                            message={errors.occupation}
                                        />
                                    </div>
                                </div>
                            </fieldset>
                            <fieldset className="grid gap-3 border-t pt-4">
                                <legend className="sr-only">
                                    Next of kin and notes
                                </legend>
                                <p aria-hidden="true" className="font-semibold">
                                    Next of kin and notes
                                </p>
                                <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="next_of_kin_name">
                                            Next of kin name
                                        </Label>
                                        <Input
                                            id="next_of_kin_name"
                                            name="next_of_kin_name"
                                            maxLength={255}
                                        />
                                        <InputError
                                            message={errors.next_of_kin_name}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="next_of_kin_relationship">
                                            Next of kin relationship
                                        </Label>
                                        <Input
                                            id="next_of_kin_relationship"
                                            name="next_of_kin_relationship"
                                            maxLength={100}
                                        />
                                        <InputError
                                            message={
                                                errors.next_of_kin_relationship
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="next_of_kin_phone">
                                            Next of kin phone
                                        </Label>
                                        <Input
                                            id="next_of_kin_phone"
                                            name="next_of_kin_phone"
                                            maxLength={50}
                                        />
                                        <InputError
                                            message={errors.next_of_kin_phone}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="notes">Notes</Label>
                                        <textarea
                                            id="notes"
                                            name="notes"
                                            maxLength={2000}
                                            className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        />
                                        <InputError message={errors.notes} />
                                    </div>
                                </div>
                            </fieldset>
                            <fieldset className="grid gap-3 sm:grid-cols-2">
                                <legend className="mb-2 font-medium">
                                    Insurance (leave blank if paying cash)
                                </legend>
                                <select
                                    name="payer_id"
                                    aria-label="Insurer"
                                    defaultValue=""
                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">No insurer</option>
                                    {insurers.map((insurer) => (
                                        <option
                                            key={insurer.id}
                                            value={insurer.id}
                                        >
                                            {insurer.name}
                                        </option>
                                    ))}
                                </select>
                                <input
                                    name="member_number"
                                    aria-label="Member number"
                                    placeholder="Member number"
                                    maxLength={100}
                                    className="h-10 rounded-md border border-input bg-background px-3 text-sm"
                                />
                                <InputError message={errors.payer_id} />
                                <InputError message={errors.member_number} />
                            </fieldset>
                            <div className="flex justify-end">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    size="lg"
                                >
                                    Register patient
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}
