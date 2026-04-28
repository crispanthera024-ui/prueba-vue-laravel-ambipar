export interface SavedRoute {
    id: number;
    origin: string | null;
    destination: string | null;
    distance_km: number;
    duration_minutes: number;
    status: string;
    created_at: string | null;
}

export interface RouteCoordinate {
    id: string;
    lat: number;
    lng: number;
}

export interface CalculateRouteResponse {
    message: string;
    total_weight: number;
    distance_km: number;
    duration_minutes: number;
    coordinates: RouteCoordinate[];
}

export interface SavedRoutesResponse {
    routes: SavedRoute[];
}