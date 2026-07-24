import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../features/auth/AuthContext';
import { FullScreenLoader } from '../shared/components/FullScreenLoader';

export function ProtectedRoute() {
    const { status } = useAuth();
    const location = useLocation();

    if (status === 'loading') {
        return <FullScreenLoader />;
    }

    if (status === 'guest') {
        const returnTo = `${location.pathname}${location.search}`;
        return <Navigate to={`/login?returnTo=${encodeURIComponent(returnTo)}`} replace />;
    }

    return <Outlet />;
}
