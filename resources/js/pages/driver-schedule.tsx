import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

type ScheduledTrip = {
    id: number;
    dispatch_time: string | null;
    arrival_time: string | null;
    truck: { truck_plate: string | null } | null;
    departure_hub: { hub_name: string | null } | null;
    destination_hub: { hub_name: string | null } | null;
};

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

function formatDateTime(value: string | null): string {
    return value ? new Date(value).toLocaleString() : 'Not scheduled';
}

export default function DriverSchedule({ trips }: { trips: ScheduledTrip[] }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Driver dashboard" />
            <div className="space-y-5 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold">Driver dashboard</h1>
                    <p className="text-muted-foreground">View your assigned trips and their departure and arrival times.</p>
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>Your trip schedule</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="text-muted-foreground border-b">
                                        <th className="p-3">Truck</th>
                                        <th className="p-3">Route</th>
                                        <th className="p-3">Departure</th>
                                        <th className="p-3">Arrival</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {trips.map((trip) => (
                                        <tr key={trip.id} className="border-b last:border-0">
                                            <td className="p-3 font-medium">{trip.truck?.truck_plate ?? 'Not assigned'}</td>
                                            <td className="p-3">
                                                {trip.departure_hub?.hub_name ?? 'Unknown'} → {trip.destination_hub?.hub_name ?? 'Unknown'}
                                            </td>
                                            <td className="p-3">{formatDateTime(trip.dispatch_time)}</td>
                                            <td className="p-3">{formatDateTime(trip.arrival_time)}</td>
                                        </tr>
                                    ))}
                                    {!trips.length && (
                                        <tr>
                                            <td className="text-muted-foreground p-6 text-center" colSpan={4}>
                                                No trips are currently assigned to your driver profile.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
