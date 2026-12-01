import { INITIAL_MOVIES, INITIAL_RESERVATIONS } from '../data/initialData';

const MOVIES_KEY = 'cine_marina_movies_v1';
const RESERVATIONS_KEY = 'cine_marina_reservations_v1';

export const getStoredMovies = () => {
  try {
    const data = localStorage.getItem(MOVIES_KEY);
    if (!data) {
      localStorage.setItem(MOVIES_KEY, JSON.stringify(INITIAL_MOVIES));
      return INITIAL_MOVIES;
    }
    return JSON.parse(data);
  } catch (err) {
    console.error("Error reading movies from localStorage", err);
    return INITIAL_MOVIES;
  }
};

export const saveMovies = (movies) => {
  try {
    localStorage.setItem(MOVIES_KEY, JSON.stringify(movies));
  } catch (err) {
    console.error("Error saving movies", err);
  }
};

export const updateMovieInStorage = (updatedMovie) => {
  try {
    const movies = getStoredMovies();
    const updated = movies.map(m => m.id === updatedMovie.id ? updatedMovie : m);
    saveMovies(updated);
    return updated;
  } catch (err) {
    console.error("Error updating movie", err);
    return [];
  }
};

export const getStoredReservations = () => {
  try {
    const data = localStorage.getItem(RESERVATIONS_KEY);
    if (!data) {
      localStorage.setItem(RESERVATIONS_KEY, JSON.stringify(INITIAL_RESERVATIONS));
      return INITIAL_RESERVATIONS;
    }
    return JSON.parse(data);
  } catch (err) {
    console.error("Error reading reservations", err);
    return INITIAL_RESERVATIONS;
  }
};

export const saveReservation = (newReservation) => {
  try {
    const current = getStoredReservations();
    const updated = [newReservation, ...current];
    localStorage.setItem(RESERVATIONS_KEY, JSON.stringify(updated));
    return updated;
  } catch (err) {
    console.error("Error saving reservation", err);
    return [];
  }
};


