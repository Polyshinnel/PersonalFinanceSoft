import { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { getExpenseCategories } from './api';

const CategoriesContext = createContext(null);

export function CategoriesProvider({ children }) {
    const [state, setState] = useState({ categories: [], loading: true, error: null });
    const refresh = useCallback(async () => {
        setState((current) => ({ ...current, loading: true, error: null }));
        try {
            const result = await getExpenseCategories();
            setState({ categories: result.data, loading: false, error: null });
        } catch (error) { setState((current) => ({ ...current, loading: false, error })); }
    }, []);
    useEffect(() => { refresh(); }, [refresh]);
    return <CategoriesContext.Provider value={{ ...state, refresh }}>{children}</CategoriesContext.Provider>;
}
export function useCategories() {
    const value = useContext(CategoriesContext);
    if (!value) throw new Error('useCategories must be used within CategoriesProvider');
    return value;
}
