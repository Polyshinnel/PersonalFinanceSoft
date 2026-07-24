import { Center, Loader } from '@mantine/core';

export function FullScreenLoader() {
    return (
        <Center mih="100vh" aria-label="Загрузка">
            <Loader />
        </Center>
    );
}
