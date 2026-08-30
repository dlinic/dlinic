import { createDietNutritionGuideScreen } from './DietNutritionGuideScreen.js';

export default {
  title: '3. 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)/07_DietNutritionGuideScreen (الحمية والتغذية العلاجية)',
  tags: ['autodocs'],
  parameters: {
    layout: 'centered',
  },
  render: (args) => createDietNutritionGuideScreen(args),
};

export const DefaultNutrition = {};
